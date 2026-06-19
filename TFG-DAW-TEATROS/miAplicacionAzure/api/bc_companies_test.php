<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$tenantId     = getenv('BC_TENANT_ID');        // GUID (para token)
$tenantDomain = getenv('BC_TENANT_DOMAIN');    // *.onmicrosoft.com (para URL BC)
$env          = getenv('BC_ENV');              // Production
$clientId     = getenv('BC_CLIENT_ID');
$clientSecret = getenv('BC_CLIENT_SECRET');

function requestToken(string $tenantId, string $clientId, string $clientSecret): array {
  $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
  $postFields = http_build_query([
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
    CURLOPT_POSTFIELDS => $postFields,
    CURLOPT_TIMEOUT => 20,
  ]);

  $res  = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err  = curl_error($ch);
  curl_close($ch);

  if ($err) {
    http_response_code(500);
    echo json_encode(['error' => 'cURL error token', 'detail' => $err], JSON_UNESCAPED_UNICODE);
    exit;
  }

  $data = json_decode((string)$res, true);
  if ($code !== 200 || !is_array($data) || empty($data['access_token'])) {
    http_response_code($code ?: 500);
    echo json_encode(['error' => 'Token failed', 'status' => $code, 'response' => $data ?? $res], JSON_UNESCAPED_UNICODE);
    exit;
  }
  return $data;
}

if (!$tenantId || !$tenantDomain || !$env || !$clientId || !$clientSecret) {
  http_response_code(500);
  echo json_encode([
    'error' => 'Faltan variables BC_* en App Service',
    'missing' => [
      'BC_TENANT_ID' => (bool)$tenantId,
      'BC_TENANT_DOMAIN' => (bool)$tenantDomain,
      'BC_ENV' => (bool)$env,
      'BC_CLIENT_ID' => (bool)$clientId,
      'BC_CLIENT_SECRET' => (bool)$clientSecret,
    ],
  ], JSON_UNESCAPED_UNICODE);
  exit;
}

$token = requestToken($tenantId, $clientId, $clientSecret);
$accessToken = $token['access_token'];

$url = "https://api.businesscentral.dynamics.com/v2.0/{$tenantDomain}/{$env}/api/v2.0/companies";

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER => [
    "Authorization: Bearer {$accessToken}",
    "Accept: application/json",
  ],
  CURLOPT_TIMEOUT => 20,
]);

$res  = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($err) {
  http_response_code(500);
  echo json_encode(['error' => 'cURL error companies', 'detail' => $err], JSON_UNESCAPED_UNICODE);
  exit;
}

$data = json_decode((string)$res, true);

if ($code !== 200) {
  http_response_code($code);
  echo json_encode(['error' => 'BC companies call failed', 'status' => $code, 'response' => $data ?? $res], JSON_UNESCAPED_UNICODE);
  exit;
}

echo json_encode(['ok' => true, 'companies' => $data['value'] ?? $data], JSON_UNESCAPED_UNICODE);