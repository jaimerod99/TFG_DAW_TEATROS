<?php
declare(strict_types=1);

/**
 * Business Central OAuth2 (client_credentials) token helper.
 *
 * Requiere variables de entorno en Azure App Service:
 * - BC_TENANT_ID
 * - BC_ENV
 * - BC_CLIENT_ID
 * - BC_CLIENT_SECRET
 */

function bc_env(string $key, ?string $default = null): string {
  $v = getenv($key);
  if ($v === false || $v === '') {
    if ($default !== null) return $default;
    throw new RuntimeException("Falta variable de entorno: {$key}");
  }
  return $v;
}

/** @return array{access_token:string, expires_in:int} */
function bc_get_token(): array {
  $tenantId = bc_env('BC_TENANT_ID');
  $clientId = bc_env('BC_CLIENT_ID');
  $clientSecret = bc_env('BC_CLIENT_SECRET');

  $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
  $post = http_build_query([
    'grant_type' => 'client_credentials',
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'scope' => 'https://api.businesscentral.dynamics.com/.default',
  ]);

  $ch = curl_init($tokenUrl);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_POSTFIELDS => $post,
    CURLOPT_TIMEOUT => 20,
  ]);

  $res = curl_exec($ch);
  $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err  = curl_error($ch);
  curl_close($ch);

  $data = json_decode((string)$res, true);
  if ($code !== 200 || !is_array($data) || empty($data['access_token'])) {
    throw new RuntimeException('Token BC falló: ' . ($err ?: json_encode($data ?: $res, JSON_UNESCAPED_UNICODE)));
  }

  return [
    'access_token' => (string)$data['access_token'],
    'expires_in' => (int)($data['expires_in'] ?? 0),
  ];
}

function bc_get_env(): string {
  return bc_env('BC_ENV');
}

function bc_get_tenant_id(): string {
  return bc_env('BC_TENANT_ID');
}
