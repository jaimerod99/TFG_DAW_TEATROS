<?php
declare(strict_types=1);

require_once __DIR__ . '/bc_client.php';

/**
 * Obtiene el companyId a usar.
 * - Si existe BC_COMPANY_ID (env), lo usa.
 * - Si no, consulta ODataV4/Company y usa el primero.
 */
function bc_get_company_id(string $accessToken): string {
  $fromEnv = getenv('BC_COMPANY_ID');
  if ($fromEnv !== false && $fromEnv !== '') return (string)$fromEnv;

  $url = bc_odata_base() . '/Company';
  $r = bc_http('GET', $url, $accessToken);
  if ($r['status'] !== 200 || !is_array($r['body_json'])) {
    throw new RuntimeException('No se pudo obtener companyId desde BC (Company list).');
  }

  $value = $r['body_json']['value'] ?? null;
  if (!is_array($value) || empty($value[0]['id'])) {
    throw new RuntimeException('Respuesta Company list sin id.');
  }

  return (string)$value[0]['id'];
}
