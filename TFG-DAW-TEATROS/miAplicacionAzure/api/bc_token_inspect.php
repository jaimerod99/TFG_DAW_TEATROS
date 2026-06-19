<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

$tenantId     = getenv('BC_TENANT_ID');        // GUID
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
    echo json_encode(['error' => 'cURL token', 'detail' => $err], JSON_UNESCAPED_UNICODE);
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

function jwt_payload(string $jwt): array {
  $parts = explode('.', $jwt);
  if (count($parts) < 2) return [];
  $payload = strtr($parts[1], '-_', '+/');
  $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
  $json = base64_decode($payload);
  return json_decode($json ?: '{}', true) ?: [];
}

if (!$tenantId || !$clientId || !$clientSecret) {
  http_response_code(500);
  echo json_encode(['error' => 'Faltan BC_TENANT_ID/BC_CLIENT_ID/BC_CLIENT_SECRET'], JSON_UNESCAPED_UNICODE);
  exit;
}

$token = requestToken($tenantId, $clientId, $clientSecret);
$payload = jwt_payload($token['access_token']);

echo json_encode([
  'ok' => true,
  'tenantId_used' => $tenantId,
  'clientId_used' => $clientId,
  'aud' => $payload['aud'] ?? null,
  'iss' => $payload['iss'] ?? null,
  'roles' => $payload['roles'] ?? null,
  'scp' => $payload['scp'] ?? null,
  'appid' => $payload['appid'] ?? null,
], JSON_UNESCAPED_UNICODE);