<?php
declare(strict_types=1);

require_once __DIR__ . '/bc_auth.php';

/**
 * Cliente HTTP simple para Business Central.
 */

/**
 * @param array<string,mixed>|null $json
 * @return array{status:int, headers:array<string,string>, body_raw:string, body_json:array<string,mixed>|null}
 */
function bc_http(string $method, string $url, string $accessToken, ?array $json = null): array {
  $headers = [
    "Authorization: Bearer {$accessToken}",
    "Accept: application/json",
  ];

  $payload = null;
  if ($json !== null) {
    $payload = json_encode($json, JSON_UNESCAPED_UNICODE);
    $headers[] = 'Content-Type: application/json';
  }

  $respHeaders = [];
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => strtoupper($method),
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_TIMEOUT => 25,
    CURLOPT_HEADERFUNCTION => function($curl, $headerLine) use (&$respHeaders) {
      $len = strlen($headerLine);
      $headerLine = trim($headerLine);
      if ($headerLine === '' || str_contains($headerLine, 'HTTP/')) return $len;
      $parts = explode(':', $headerLine, 2);
      if (count($parts) === 2) {
        $k = strtolower(trim($parts[0]));
        $v = trim($parts[1]);
        $respHeaders[$k] = $v;
      }
      return $len;
    },
  ]);

  $body = (string)curl_exec($ch);
  $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err = curl_error($ch);
  curl_close($ch);

  $jsonOut = null;
  $decoded = json_decode($body, true);
  if (is_array($decoded)) $jsonOut = $decoded;

  if ($err) {
    // No lanzamos excepción aquí: dejamos que el caller decida.
    return [
      'status' => $status ?: 0,
      'headers' => $respHeaders,
      'body_raw' => $body,
      'body_json' => $jsonOut,
    ];
  }

  return [
    'status' => $status,
    'headers' => $respHeaders,
    'body_raw' => $body,
    'body_json' => $jsonOut,
  ];
}

/**
 * Base URL API v2.0 (REST) (no ODataV4).
 */
function bc_api_base(): string {
  $tenantId = bc_get_tenant_id();
  $env = bc_get_env();
  return "https://api.businesscentral.dynamics.com/v2.0/{$tenantId}/{$env}/api/v2.0";
}

/**
 * Base URL ODataV4 (para Company list, etc.)
 */
function bc_odata_base(): string {
  $tenantId = bc_get_tenant_id();
  $env = bc_get_env();
  return "https://api.businesscentral.dynamics.com/v2.0/{$tenantId}/{$env}/ODataV4";
}
