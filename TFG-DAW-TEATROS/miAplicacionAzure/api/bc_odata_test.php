<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

$tenantId = getenv('BC_TENANT_ID');
$env = getenv('BC_ENV');
$clientId = getenv('BC_CLIENT_ID');
$clientSecret = getenv('BC_CLIENT_SECRET');

function token(string $tenantId, string $clientId, string $clientSecret): string {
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
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $data = json_decode((string)$res, true);
  if ($code !== 200 || empty($data['access_token'])) {
    http_response_code($code ?: 500);
    echo json_encode(['error'=>'Token failed','status'=>$code,'response'=>$data ?? $res], JSON_UNESCAPED_UNICODE);
    exit;
  }
  return $data['access_token'];
}

$accessToken = token($tenantId, $clientId, $clientSecret);

// ODataV4 endpoint (lista Company)
$url = "https://api.businesscentral.dynamics.com/v2.0/{$tenantId}/{$env}/ODataV4/Company";

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER => [
    "Authorization: Bearer {$accessToken}",
    "Accept: application/json",
  ],
  CURLOPT_TIMEOUT => 20,
]);

$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode((string)$res, true);

http_response_code($code ?: 500);
echo json_encode(['status'=>$code,'response'=>$data ?? $res], JSON_UNESCAPED_UNICODE);