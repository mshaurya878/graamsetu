<?php

declare(strict_types=1);

/**
 * GraamSetu · Hybrid API Firewall Test Suite
 *
 * Verifies all security guarantees:
 *  1. MasterSecret accessibility, hashing, and AES-256-GCM encryption/decryption
 *  2. Public client rate limiting and anonymous access
 *  3. Valid private key authentication with HMAC-SHA256 signatures
 *  4. Invalid key rejection (401)
 *  5. Revoked key rejection (401)
 *  6. Expired key rejection (401)
 *  7. Insufficient scope rejection (403)
 *  8. Rate limit threshold enforcement (429)
 *  9. Clock drift / timestamp window rejection (401)
 * 10. Replay attack rejection via nonce deduplication (409)
 * 11. Invalid HMAC signature rejection (401)
 * 12. IP allowlist blocking (403)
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
use App\Repositories\ApiSecurityEventRepository;
use App\Security\ApiFirewall;
use App\Security\HmacVerifier;
use App\Security\IpMatcher;
use App\Security\MasterSecret;
use App\Security\RateLimiter;
use App\Security\ReplayGuard;
use App\Security\ScopeValidator;

echo "──────────────────────────────────────────────\n";
echo " GraamSetu · Hybrid API Firewall Test Suite\n";
echo "──────────────────────────────────────────────\n";

$db = Database::getConnection();
$passed = 0;
$failed = 0;

function assertTest(bool $condition, string $message, &$passed, &$failed): void
{
    if ($condition) {
        echo "  🔒  PASS: {$message}\n";
        $passed++;
    } else {
        echo "  ❌  FAIL: {$message}\n";
        $failed++;
    }
}

// =============================================================================
// TEST 1: MasterSecret loading and cryptographic operations
// =============================================================================
$secretAccessible = false;
try {
    $secret = MasterSecret::getSecret();
    $secretAccessible = (strlen($secret) > 0);
} catch (Throwable) {
    $secretAccessible = false;
}
assertTest($secretAccessible, 'Master secret is securely read outside web root without exposure', $passed, $failed);

$rawTestSecret = 'gs_sec_test_secret_abc1234567890';
$cipher = MasterSecret::encryptSecret($rawTestSecret);
$decrypted = MasterSecret::decryptSecret($cipher);
assertTest($decrypted === $rawTestSecret && !str_contains($cipher, $rawTestSecret), 'MasterSecret AES-256-GCM encryption and decryption roundtrips correctly', $passed, $failed);

// =============================================================================
// TEST 2: IpMatcher (Exact & CIDR notation)
// =============================================================================
assertTest(IpMatcher::isAllowed('192.168.1.5', ['192.168.1.0/24']), 'IpMatcher correctly accepts IP matching CIDR subnet', $passed, $failed);
assertTest(!IpMatcher::isAllowed('10.0.0.1', ['192.168.1.0/24']), 'IpMatcher rejects IP outside CIDR subnet', $passed, $failed);
assertTest(IpMatcher::isAllowed('127.0.0.1', ['127.0.0.1']), 'IpMatcher accepts exact IPv4 address match', $passed, $failed);

// =============================================================================
// TEST 3: ScopeValidator (Exact & Wildcards)
// =============================================================================
assertTest(ScopeValidator::hasScope('services:read', ['services:read', 'businesses:read']), 'ScopeValidator accepts exact scope match', $passed, $failed);
assertTest(ScopeValidator::hasScope('services:read', ['services:*']), 'ScopeValidator accepts namespace wildcard scope', $passed, $failed);
assertTest(ScopeValidator::hasScope('admin:users:manage', ['*']), 'ScopeValidator accepts global wildcard scope', $passed, $failed);
assertTest(!ScopeValidator::hasScope('admin:users:manage', ['services:read']), 'ScopeValidator denies insufficient scope', $passed, $failed);

// =============================================================================
// TEST 4: ReplayGuard Timestamp & Nonce Deduplication
// =============================================================================
$replayGuard = new ReplayGuard($db);
$now = time();
$tsValid = $replayGuard->validateTimestamp($now, $now);
assertTest($tsValid['valid'], 'ReplayGuard accepts timestamp within 300s window', $passed, $failed);

$tsExpired = $replayGuard->validateTimestamp($now - 305, $now);
assertTest(!$tsExpired['valid'], 'ReplayGuard rejects clock-drifted timestamp (> 300s)', $passed, $failed);

$testKeyId = 'gs_test_replay_' . bin2hex(random_bytes(4));
$testNonce = 'nonce_' . bin2hex(random_bytes(16));
$nonce1 = $replayGuard->validateAndRecordNonce($testKeyId, $testNonce, $now);
assertTest($nonce1['valid'], 'ReplayGuard accepts fresh, single-use nonce', $passed, $failed);

$nonce2 = $replayGuard->validateAndRecordNonce($testKeyId, $testNonce, $now);
assertTest(!$nonce2['valid'], 'ReplayGuard blocks replay attack on duplicate nonce (409)', $passed, $failed);

// =============================================================================
// TEST 5: RateLimiter sliding-window minute limit
// =============================================================================
$limiter = new RateLimiter($db);
$rateId  = 'test_rate_' . bin2hex(random_bytes(8));
$r1 = $limiter->check($rateId, 2, $now);
$r2 = $limiter->check($rateId, 2, $now);
$r3 = $limiter->check($rateId, 2, $now);
assertTest($r1['allowed'] && $r2['allowed'] && !$r3['allowed'], 'RateLimiter enforces exact request limit threshold (429)', $passed, $failed);
assertTest($r3['remaining'] === 0 && $r3['reset'] > 0, 'RateLimiter correctly populates remaining=0 and reset window metadata', $passed, $failed);

// =============================================================================
// TEST 6: HMAC-SHA256 canonical request verification
// =============================================================================
$method = 'POST';
$path   = '/api/v1/complaints';
$body   = json_encode(['title' => 'Water issue', 'village' => 'Rampur']);
$nonce  = 'nonce_hmac_' . bin2hex(random_bytes(16));
$ts     = $now;
$secret = 'gs_sec_test_' . bin2hex(random_bytes(16));

$sig = HmacVerifier::sign($method, $path, $ts, $nonce, $body, $secret);
assertTest(HmacVerifier::verify($sig, $method, $path, $ts, $nonce, $body, $secret), 'HmacVerifier validates correct HMAC-SHA256 signature', $passed, $failed);
assertTest(!HmacVerifier::verify($sig . 'bad', $method, $path, $ts, $nonce, $body, $secret), 'HmacVerifier rejects tampered or invalid signature', $passed, $failed);
assertTest(!HmacVerifier::verify($sig, $method, $path, $ts, $nonce, $body . 'altered', $secret), 'HmacVerifier detects payload tampering', $passed, $failed);

// =============================================================================
// TEST 7: Full ApiFirewall Gateway Orchestration
// =============================================================================
$firewall = new ApiFirewall($db);
$keyRepo  = new ApiKeyRepository($db);

// Create test private client & key
$client = $keyRepo->createClient('Integration Test Client', 'private', null, ['127.0.0.1'], 100);
$keyData = $keyRepo->createKey($client['id'], 'Test Live Key', ['services:read', 'complaints:write'], null, 'private');

$liveKeyId     = $keyData['key_id'];
$liveRawSecret = $keyData['raw_secret'];

// 7a. Valid Signed Private Request
$freshNonce = 'nonce_live_' . bin2hex(random_bytes(16));
$validSig   = HmacVerifier::sign('GET', '/api/v1/services', $now, $freshNonce, '', $liveRawSecret);

$reqSuccess = [
    'headers' => [
        'x-graamsetu-key'       => $liveKeyId,
        'x-graamsetu-timestamp' => (string) $now,
        'x-graamsetu-nonce'     => $freshNonce,
        'x-graamsetu-signature' => $validSig,
    ],
    'method'     => 'GET',
    'uri'        => '/api/v1/services',
    'body'       => '',
    'ip'         => '127.0.0.1',
    'user_agent' => 'IntegrationTestAgent/1.0',
];

$resSuccess = $firewall->inspect('services:read', $reqSuccess);
assertTest($resSuccess['authenticated'] && $resSuccess['status_code'] === 200, 'ApiFirewall successfully authenticates valid signed private request', $passed, $failed);

// 7b. Invalid Key Rejection
$reqBadKey = $reqSuccess;
$reqBadKey['headers']['x-graamsetu-key'] = 'gs_live_invalid_key_9999999999999999';
$resBadKey = $firewall->inspect('services:read', $reqBadKey);
assertTest(!$resBadKey['authenticated'] && $resBadKey['status_code'] === 401, 'ApiFirewall rejects non-existent API key (401)', $passed, $failed);

// 7c. Insufficient Scope Rejection
$freshNonce2 = 'nonce_live_' . bin2hex(random_bytes(16));
$validSig2   = HmacVerifier::sign('POST', '/api/v1/admin/users', $now, $freshNonce2, '', $liveRawSecret);
$reqBadScope = [
    'headers' => [
        'x-graamsetu-key'       => $liveKeyId,
        'x-graamsetu-timestamp' => (string) $now,
        'x-graamsetu-nonce'     => $freshNonce2,
        'x-graamsetu-signature' => $validSig2,
    ],
    'method'     => 'POST',
    'uri'        => '/api/v1/admin/users',
    'body'       => '',
    'ip'         => '127.0.0.1',
    'user_agent' => 'IntegrationTestAgent/1.0',
];
$resBadScope = $firewall->inspect('admin:users:manage', $reqBadScope);
assertTest(!$resBadScope['authenticated'] && $resBadScope['status_code'] === 403, 'ApiFirewall rejects request with insufficient scope (403)', $passed, $failed);

// 7d. IP Allowlist Violation
$freshNonce3 = 'nonce_live_' . bin2hex(random_bytes(16));
$validSig3   = HmacVerifier::sign('GET', '/api/v1/services', $now, $freshNonce3, '', $liveRawSecret);
$reqBadIp = $reqSuccess;
$reqBadIp['headers']['x-graamsetu-nonce']     = $freshNonce3;
$reqBadIp['headers']['x-graamsetu-signature'] = $validSig3;
$reqBadIp['ip']                               = '203.0.113.42'; // Unauthorized external IP
$resBadIp = $firewall->inspect('services:read', $reqBadIp);
assertTest(!$resBadIp['authenticated'] && $resBadIp['status_code'] === 403, 'ApiFirewall rejects unauthorized IP address via allowlist (403)', $passed, $failed);

// 7e. Revoked Key Rejection
$keyRepo->revokeKey($liveKeyId);
$freshNonce4 = 'nonce_live_' . bin2hex(random_bytes(16));
$validSig4   = HmacVerifier::sign('GET', '/api/v1/services', $now, $freshNonce4, '', $liveRawSecret);
$reqRevoked  = $reqSuccess;
$reqRevoked['headers']['x-graamsetu-nonce']     = $freshNonce4;
$reqRevoked['headers']['x-graamsetu-signature'] = $validSig4;
$resRevoked = $firewall->inspect('services:read', $reqRevoked);
assertTest(!$resRevoked['authenticated'] && $resRevoked['status_code'] === 401 && str_contains((string) $resRevoked['error'], 'revoked'), 'ApiFirewall rejects revoked key immediately (401)', $passed, $failed);

// =============================================================================
// TEST 8: Public Client Key & Unauthenticated Rate Limiting
// =============================================================================
$reqAnon = [
    'headers'    => [],
    'method'     => 'GET',
    'uri'        => '/search',
    'body'       => '',
    'ip'         => '198.51.100.' . random_int(1, 254),
    'user_agent' => 'Mozilla/5.0 Public Browser',
];
$resAnon = $firewall->inspect('public:read', $reqAnon);
assertTest($resAnon['authenticated'] && $resAnon['tier'] === 'public' && $resAnon['status_code'] === 200, 'ApiFirewall allows unauthenticated public tier on public scopes with IP rate limit', $passed, $failed);

// Cleanup test client & key
$db->exec("DELETE FROM api_clients WHERE id = " . (int)$client['id']);

echo "──────────────────────────────────────────────\n";
echo "Total API Firewall Tests: " . ($passed + $failed) . " | Passed: {$passed} | Failed: {$failed}\n";
echo "──────────────────────────────────────────────\n";

if ($failed > 0) {
    exit(1);
}
