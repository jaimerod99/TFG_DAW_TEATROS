<?php
declare(strict_types=1);

require_once __DIR__ . '/bc_company.php';

/**
 * Sincroniza un usuario de la tabla dbo.usuarios a Customer de Business Central.
 *
 * - Idempotente: si existe web_customer_map.web_user_id, no crea de nuevo.
 * - Evita duplicados: intenta buscar en BC por email.
 * - Loguea en dbo.integration_log.
 */

/**
 * @return array{ok:bool, bc_customer_no?:string, bc_customer_id?:string, message?:string}
 */
function sync_user_customer_to_bc(PDO $pdo, int $webUserId): array {
  // 1) Cargar usuario
  $st = $pdo->prepare('SELECT idUsuario, Nombre, Email FROM usuarios WHERE idUsuario = ?');
  $st->execute([$webUserId]);
  $u = $st->fetch(PDO::FETCH_ASSOC);
  if (!$u) {
    return ['ok' => false, 'message' => 'Usuario no encontrado en SQL'];
  }

  $nombre = (string)$u['Nombre'];
  $email  = (string)$u['Email'];

  // 2) Si ya hay mapping, salir
  $st = $pdo->prepare('SELECT bc_customer_no, bc_system_id FROM web_customer_map WHERE web_user_id = ?');
  $st->execute([$webUserId]);
  $map = $st->fetch(PDO::FETCH_ASSOC);
  if ($map && !empty($map['bc_customer_no'])) {
    return [
      'ok' => true,
      'bc_customer_no' => (string)$map['bc_customer_no'],
      'bc_customer_id' => $map['bc_system_id'] ? (string)$map['bc_system_id'] : null,
      'message' => 'Ya estaba sincronizado (mapping existente).',
    ];
  }

  // 3) Token
  try {
    $tk = bc_get_token();
    $accessToken = $tk['access_token'];
  } catch (Throwable $e) {
    _il($pdo, 'customer_sync', (string)$webUserId, 'FAILED', 'Token BC falló: ' . $e->getMessage(), null);
    return ['ok' => false, 'message' => 'Token BC falló'];
  }

  // 4) Company id
  try {
    $companyId = bc_get_company_id($accessToken);
  } catch (Throwable $e) {
    _il($pdo, 'customer_sync', (string)$webUserId, 'FAILED', 'CompanyId BC falló: ' . $e->getMessage(), null);
    return ['ok' => false, 'message' => 'CompanyId BC falló'];
  }

  // 5) Buscar customer por email (si BC tiene ese campo)
  $base = bc_api_base();
  $emailEsc = str_replace("'", "''", $email);
  $findUrl = $base . "/companies({$companyId})/customers?\$filter=email eq '{$emailEsc}'";

  $found = bc_http('GET', $findUrl, $accessToken);
  $bcCustomer = null;
  if ($found['status'] === 200 && is_array($found['body_json'])) {
    $value = $found['body_json']['value'] ?? null;
    if (is_array($value) && !empty($value[0])) {
      $bcCustomer = $value[0];
    }
  }

  // 6) Si no existe, crear
  if (!$bcCustomer) {
    // OJO: campos mínimos suelen ser displayName y (si aplica) email.
    $payload = [
      'displayName' => $nombre,
      'email' => $email,
    ];

    $createUrl = $base . "/companies({$companyId})/customers";
    $created = bc_http('POST', $createUrl, $accessToken, $payload);

    if (!in_array($created['status'], [200, 201], true) || !is_array($created['body_json'])) {
      _il($pdo, 'customer_sync', (string)$webUserId, 'FAILED',
        'Crear Customer en BC falló (HTTP ' . $created['status'] . ')',
        json_encode(['req'=>$payload,'res'=>$created['body_json'] ?? $created['body_raw']], JSON_UNESCAPED_UNICODE)
      );
      return ['ok' => false, 'message' => 'No se pudo crear Customer en BC'];
    }

    $bcCustomer = $created['body_json'];
  }

  // 7) Guardar mapping
  $bcNo = (string)($bcCustomer['number'] ?? '');
  $bcId = (string)($bcCustomer['id'] ?? '');
  if ($bcNo === '') {
    _il($pdo, 'customer_sync', (string)$webUserId, 'FAILED', 'Respuesta BC sin customer number', json_encode($bcCustomer, JSON_UNESCAPED_UNICODE));
    return ['ok' => false, 'message' => 'BC devolvió Customer sin number'];
  }

  // MERGE en SQL (SQL Server) -> intentamos UPDATE y si no existe INSERT.
  $pdo->beginTransaction();
  try {
    $up = $pdo->prepare('UPDATE web_customer_map SET bc_customer_no=?, bc_system_id=?, email_snapshot=?, updated_at=SYSUTCDATETIME() WHERE web_user_id=?');
    $up->execute([$bcNo, $bcId ?: null, $email, $webUserId]);

    if ($up->rowCount() === 0) {
      $ins = $pdo->prepare('INSERT INTO web_customer_map (web_user_id, bc_customer_no, bc_system_id, email_snapshot, status, created_at, updated_at)
                            VALUES (?, ?, ?, ?, N\'ACTIVE\', SYSUTCDATETIME(), SYSUTCDATETIME())');
      $ins->execute([$webUserId, $bcNo, $bcId ?: null, $email]);
    }

    _il($pdo, 'customer_sync', (string)$webUserId, 'OK', 'Customer sincronizado', json_encode(['bc_customer_no'=>$bcNo,'bc_id'=>$bcId], JSON_UNESCAPED_UNICODE));

    $pdo->commit();
  } catch (Throwable $e) {
    $pdo->rollBack();
    _il($pdo, 'customer_sync', (string)$webUserId, 'FAILED', 'Guardar mapping falló: ' . $e->getMessage(), null);
    return ['ok' => false, 'message' => 'No se pudo guardar mapping en SQL'];
  }

  return ['ok' => true, 'bc_customer_no' => $bcNo, 'bc_customer_id' => $bcId, 'message' => 'Sincronizado'];
}

function _il(PDO $pdo, string $area, ?string $entityId, string $status, ?string $message, ?string $payload): void {
  try {
    $st = $pdo->prepare('INSERT INTO integration_log (area, entity_id, status, message, payload) VALUES (?, ?, ?, ?, ?)');
    $st->execute([$area, $entityId, $status, $message, $payload]);
  } catch (Throwable $e) {
    // Último recurso: no romper la app si el log falla
    error_log('integration_log failed: ' . $e->getMessage());
  }
}
