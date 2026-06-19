<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$tenantId = getenv('BC_TENANT_ID');
$clientId = getenv('BC_CLIENT_ID');
$clientSecret = getenv('BC_CLIENT_SECRET');

if (!$tenantId || !$clientId || !$clientSecret) {
  http_response_code(500);
  echo json_encode(['error' => 'Faltan variables de entorno BC_* en App Service']);
  exit;
}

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

$res = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err) {
  http_response_code(500);
  echo json_encode(['error' => 'cURL error', 'detail' => $err]);
  exit;
}

$data = json_decode((string)$res, true);

if ($code !== 200) {
  http_response_code($code);
  echo json_encode(['error' => 'Token request failed', 'status' => $code, 'response' => $data ?? $res]);
  exit;
}

// NO devuelvas el token completo en producción. Para test, mostramos solo que existe.
echo json_encode([
  'ok' => true,
  'token_type' => $data['token_type'] ?? null,
  'expires_in' => $data['expires_in'] ?? null,
  'has_access_token' => isset($data['access_token']),
]);