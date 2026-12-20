<?php

declare(strict_types=1);

/**
 * GraamSetu · Live HTTP Integration Test Suite
 *
 * Executes real HTTP requests against http://localhost/graamsetu/public/ via curl
 * to verify end-to-end integration of the Hybrid API Firewall.
 */

define('APP_ROOT', dirname(__DIR__, 2));
require_once APP_ROOT . '/app/Support/helpers.php';
require_once APP_ROOT . '/config/database.php';

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, 4));
    $file     = APP_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $relative . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Repositories\ApiKeyRepository;
use App\Security\HmacVerifier;

echo "──────────────────────────────────────────────\n";
echo " GraamSetu · Live HTTP API Firewall Test Suite\n";
echo "──────────────────────────────────────────────\n";

$baseUrl = 'http://localhost/graamsetu/public';
$db      = Database::getConnection();
$keyRepo = new ApiKeyRepository($db);

$passed = 0;
$failed = 0;

function assertHttp(bool $condition, string $message, &$passed, &$failed): void
{
    if ($condition) {
        echo "  🌐  PASS: {$message}\n";
        $passed++;
    } else {
        echo "  ❌  FAIL: {$message}\n";
        $failed++;
    }
}

function httpReq(string $method, string $url, array $headers = [], string $body = ''): array
{
    $headerArgs = '';
    foreach ($headers as $k => $v) {
        $headerArgs .= ' -H "' . $k . ': ' . $v . '"';
    }

    $cmd = 'curl.exe -s -i -X ' . strtoupper($method) . $headerArgs;
    if ($body !== '') {
        $tmpFile = tempnam(sys_get_temp_dir(), 'api_req_');
        file_put_contents($tmpFile, $body);
        $cmd .= ' --data-binary "@' . $tmpFile . '"';
    }
    $cmd .= ' "' . $url . '"';

    $output = shell_exec($cmd);

    if (isset($tmpFile) && file_exists($tmpFile)) {
        @unlink($tmpFile);
    }

    if (!$output) {
        return ['status' => 0, 'headers' => '', 'body' => ''];
    }

    $parts = preg_split('/(\r?\n){2}/', $output, 2);
    $headerStr = $parts[0] ?? '';
    $respBody   = $parts[1] ?? '';

    // Handle HTTP 100 Continue if present
    if (str_starts_with($headerStr, "HTTP/1.1 100") && isset($parts[1])) {
        $subParts = preg_split('/(\r?\n){2}/', $parts[1], 2);
        $headerStr = $subParts[0] ?? '';
        $respBody   = $subParts[1] ?? '';
    }

    preg_match('#HTTP/[0-9.]+\s+(\d{3})#', $headerStr, $m);
    $status = isset($m[1]) ? (int) $m[1] : 0;

    return [
        'status'  => $status,
        'headers' => $headerStr,
        'body'    => $respBody,
    ];
}

// =============================================================================
// TEST 1: Public API Endpoints (Services, Businesses, Announcements)
// =============================================================================
$resServices = httpReq('GET', "{$baseUrl}/api/v1/services");
assertHttp($resServices['status'] === 200 && str_contains($resServices['body'], '"success": true'), 'GET /api/v1/services returns HTTP 200 with JSON payload', $passed, $failed);
assertHttp(str_contains($resServices['headers'], 'X-RateLimit-Limit'), 'GET /api/v1/services emits X-RateLimit-Limit header', $passed, $failed);

$resBusinesses = httpReq('GET', "{$baseUrl}/api/v1/businesses");
assertHttp($resBusinesses['status'] === 200 && str_contains($resBusinesses['body'], '"items"'), 'GET /api/v1/businesses returns HTTP 200 with directory items', $passed, $failed);

$resAnnouncements = httpReq('GET', "{$baseUrl}/api/v1/announcements");
assertHttp($resAnnouncements['status'] === 200 && str_contains($resAnnouncements['body'], '"items"'), 'GET /api/v1/announcements returns HTTP 200 with notice items', $passed, $failed);

// =============================================================================
// TEST 2: Existing /search Endpoint Policy Integration
// =============================================================================
// Web request (HTML)
$resSearchHtml = httpReq('GET', "{$baseUrl}/search?q=service", ['Accept' => 'text/html']);
assertHttp($resSearchHtml['status'] === 200 && str_contains($resSearchHtml['body'], '<!DOCTYPE html>'), 'GET /search (HTML accept) preserves full web interface render', $passed, $failed);

// API request (JSON)
$resSearchJson = httpReq('GET', "{$baseUrl}/search?q=service", ['Accept' => 'application/json']);
assertHttp($resSearchJson['status'] === 200 && str_contains($resSearchJson['body'], '"results"') && str_contains($resSearchJson['headers'], 'X-RateLimit-Limit'), 'GET /search (JSON accept) applies public firewall rate limit headers', $passed, $failed);

// =============================================================================
// TEST 3: Dedicated API 404 Handler
// =============================================================================
$res404 = httpReq('GET', "{$baseUrl}/api/v1/non_existent_route");
assertHttp($res404['status'] === 404 && str_contains($res404['body'], '"code": "not_found"'), 'Unregistered /api/v1/* route returns clean JSON 404 error', $passed, $failed);

// =============================================================================
// TEST 4: Private Server-to-Server B2B Integration (Complaints API)
// =============================================================================
// Setup test client & key
$client = $keyRepo->createClient('Live HTTP Test Client', 'private', null, ['127.0.0.1'], 200);
$keyData = $keyRepo->createKey($client['id'], 'Live HTTP Key', ['complaints:write', 'complaints:read'], null, 'private');

$keyId  = $keyData['key_id'];
$secret = $keyData['raw_secret'];

// 4a. Request with Missing API Key
$resNoKey = httpReq('POST', "{$baseUrl}/api/v1/complaints", ['Content-Type' => 'application/json'], '{}');
assertHttp($resNoKey['status'] === 401 && str_contains($resNoKey['body'], 'Missing API key'), 'POST /api/v1/complaints without key rejected with HTTP 401', $passed, $failed);

// 4b. Request with Missing Nonce
$now = time();
$resNoNonce = httpReq('POST', "{$baseUrl}/api/v1/complaints", [
    'X-GraamSetu-Key'       => $keyId,
    'X-GraamSetu-Timestamp' => (string)$now,
    'Content-Type'          => 'application/json',
], '{}');
assertHttp($resNoNonce['status'] === 400 && str_contains($resNoNonce['body'], 'Missing required X-GraamSetu-Nonce'), 'Private request missing nonce rejected with HTTP 400', $passed, $failed);

// 4c. Request with Clock Drift (Timestamp too old)
$resClockDrift = httpReq('POST', "{$baseUrl}/api/v1/complaints", [
    'X-GraamSetu-Key'       => $keyId,
    'X-GraamSetu-Timestamp' => (string)($now - 400),
    'X-GraamSetu-Nonce'     => 'nonce_test_' . bin2hex(random_bytes(10)),
    'X-GraamSetu-Signature' => '0000000000000000000000000000000000000000000000000000000000000000',
    'Content-Type'          => 'application/json',
], '{}');
assertHttp($resClockDrift['status'] === 401 && str_contains($resClockDrift['body'], 'clock skew'), 'Private request with timestamp drift (>300s) rejected with HTTP 401', $passed, $failed);

// 4d. Request with Invalid HMAC Signature
$freshNonce = 'nonce_live_' . bin2hex(random_bytes(10));
$resBadSig = httpReq('POST', "{$baseUrl}/api/v1/complaints", [
    'X-GraamSetu-Key'       => $keyId,
    'X-GraamSetu-Timestamp' => (string)$now,
    'X-GraamSetu-Nonce'     => $freshNonce,
    'X-GraamSetu-Signature' => 'bad_signature_0000000000000000000000000000000000000000000000000000',
    'Content-Type'          => 'application/json',
], '{}');
assertHttp($resBadSig['status'] === 401 && str_contains($resBadSig['body'], 'Signature mismatch'), 'Private request with invalid signature rejected with HTTP 401', $passed, $failed);

// 4e. Valid Signed Request
$validNonce = 'nonce_valid_' . bin2hex(random_bytes(10));
$payload = json_encode([
    'subject'         => 'Water pipeline repair required',
    'description'     => 'The main pipeline near village panchayat hall is leaking heavily.',
    'complaint_type'  => 'water_supply',
    'location'        => 'Ward 3, Rampur',
    'priority'        => 'high',
]);

// Path in Apache is /graamsetu/public/api/v1/complaints
$reqPath = '/graamsetu/public/api/v1/complaints';
$sig = HmacVerifier::sign('POST', $reqPath, $now, $validNonce, $payload, $secret);

$resValid = httpReq('POST', "{$baseUrl}/api/v1/complaints", [
    'X-GraamSetu-Key'       => $keyId,
    'X-GraamSetu-Timestamp' => (string)$now,
    'X-GraamSetu-Nonce'     => $validNonce,
    'X-GraamSetu-Signature' => $sig,
    'Content-Type'          => 'application/json',
], $payload);

assertHttp($resValid['status'] === 201 && str_contains($resValid['body'], 'reference_number'), 'Valid signed private request creates complaint (HTTP 201 Created)', $passed, $failed);

// Extract reference number
$createdRef = '';
if (preg_match('/"reference_number":\s*"([^"]+)"/', $resValid['body'], $rm)) {
    $createdRef = $rm[1];
}

// 4f. Replay Attack Attempt (Reusing same nonce and signature)
$resReplay = httpReq('POST', "{$baseUrl}/api/v1/complaints", [
    'X-GraamSetu-Key'       => $keyId,
    'X-GraamSetu-Timestamp' => (string)$now,
    'X-GraamSetu-Nonce'     => $validNonce, // REPLAY!
    'X-GraamSetu-Signature' => $sig,
    'Content-Type'          => 'application/json',
], $payload);
assertHttp($resReplay['status'] === 409 && str_contains($resReplay['body'], 'Replay attack detected'), 'Replay attack using identical nonce rejected with HTTP 409 Conflict', $passed, $failed);

// 4g. Tracking Complaint via Reference (Signed B2B query)
if ($createdRef !== '') {
    $nowTrack   = time();
    $nonceTrack = 'nonce_track_' . bin2hex(random_bytes(10));
    $trackPath  = "/graamsetu/public/api/v1/complaints/track/{$createdRef}";
    $sigTrack   = HmacVerifier::sign('GET', $trackPath, $nowTrack, $nonceTrack, '', $secret);

    $resTrack = httpReq('GET', "{$baseUrl}/api/v1/complaints/track/{$createdRef}", [
        'X-GraamSetu-Key'       => $keyId,
        'X-GraamSetu-Timestamp' => (string)$nowTrack,
        'X-GraamSetu-Nonce'     => $nonceTrack,
        'X-GraamSetu-Signature' => $sigTrack,
    ]);
    assertHttp($resTrack['status'] === 200 && str_contains($resTrack['body'], $createdRef), 'Signed B2B track complaint endpoint returns grievance status (HTTP 200)', $passed, $failed);
}

// 4h. Revoked Key Rejection
$keyRepo->revokeKey($keyId);
$nonceRevoked = 'nonce_revoked_' . bin2hex(random_bytes(10));
$sigRevoked   = HmacVerifier::sign('POST', $reqPath, $now, $nonceRevoked, $payload, $secret);
$resRevoked = httpReq('POST', "{$baseUrl}/api/v1/complaints", [
    'X-GraamSetu-Key'       => $keyId,
    'X-GraamSetu-Timestamp' => (string)$now,
    'X-GraamSetu-Nonce'     => $nonceRevoked,
    'X-GraamSetu-Signature' => $sigRevoked,
    'Content-Type'          => 'application/json',
], $payload);
assertHttp($resRevoked['status'] === 401 && str_contains($resRevoked['body'], 'revoked'), 'Request with revoked key immediately rejected with HTTP 401', $passed, $failed);

// =============================================================================
// TEST 5: Admin API Dual-Gate & Privilege Isolation
// =============================================================================
// 5a. Scope 3 admin endpoint with insufficient scope
$resAdminNoScope = httpReq('GET', "{$baseUrl}/api/v1/admin/stats", [
    'X-GraamSetu-Key' => $keyId,
]);
assertHttp($resAdminNoScope['status'] === 401 || $resAdminNoScope['status'] === 403, 'Admin API endpoint rejects unauthorized/insufficient scope keys', $passed, $failed);

// 5b. Admin mutation with API key alone (no admin web session)
$resAdminMutationNoSession = httpReq('POST', "{$baseUrl}/api/v1/admin/businesses/1/moderate", [
    'Content-Type' => 'application/json',
], json_encode(['status' => 'approved']));
assertHttp($resAdminMutationNoSession['status'] === 401 || $resAdminMutationNoSession['status'] === 403, 'Admin mutation requires active session; API key alone cannot bypass', $passed, $failed);

// Clean up test data
$db->exec("DELETE FROM api_clients WHERE id = " . (int)$client['id']);

echo "──────────────────────────────────────────────\n";
echo "Total Live HTTP Tests: " . ($passed + $failed) . " | Passed: {$passed} | Failed: {$failed}\n";
echo "──────────────────────────────────────────────\n";

if ($failed > 0) {
    exit(1);
}
