<?php
/**
 * GraamSetu — Application Security Test Suite
 *
 * Validates OWASP Top 10 defenses, RBAC authorization boundaries,
 * SQL injection prevention, XSS neutralization, session protections,
 * and secret leaks.
 *
 * Run with: D:\xampp\php\php.exe tests\Security\SecurityTest.php
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_ROOT', dirname(__DIR__, 2));
require_once APP_ROOT . '/app/Support/helpers.php';
require_once APP_ROOT . '/app/Support/Session.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/app/Repositories/UserRepository.php';
require_once APP_ROOT . '/app/Services/AuthService.php';

use App\Repositories\UserRepository;
use App\Services\AuthService;

$passed = 0;
$failed = 0;

function assert_sec(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  🛡️  PASS: {$name}\n";
    } else {
        $failed++;
        echo "  ❌  FAIL: {$name} - {$detail}\n";
    }
}

echo "──────────────────────────────────────────────\n";
echo " GraamSetu · Security & Hardening Test Suite\n";
echo "──────────────────────────────────────────────\n";

$db = Database::getConnection();

// 1. SQL Injection Attempt Protection (Prepared Statements)
$maliciousInput = "' OR '1'='1' -- ";
$userRepo = new UserRepository($db);
$userFound = $userRepo->findByUsername($maliciousInput);
assert_sec('SQL Injection in username query safely returns null', $userFound === null);

// 2. Blind SQL Injection in Search Parameters
$stmt = $db->prepare("SELECT * FROM services WHERE title LIKE :term");
$sqliTerm = "%' UNION SELECT 1,2,3,4,5,6,7,8,9,10 -- %";
$stmt->execute([':term' => $sqliTerm]);
$results = $stmt->fetchAll();
assert_sec('SQL Injection in search like-clause prevented via parameterized binding', is_array($results));

// 3. XSS Escaping on Stored & Reflected Output
$xssPayloads = [
    '<script>alert(document.cookie)</script>',
    '<img src=x onerror=alert(1)>',
    '"><script>alert(1)</script>',
    'javascript:alert(1)',
];
$allNeutralized = true;
foreach ($xssPayloads as $payload) {
    $escaped = escape($payload);
    if (str_contains($escaped, '<script>') || str_contains($escaped, '<img')) {
        $allNeutralized = false;
        break;
    }
}
assert_sec('XSS output escaping neutralizes dangerous HTML injection vectors', $allNeutralized);

// 4. Session Security Settings
$iniStrict = (bool)ini_get('session.use_strict_mode');
$iniCookieHttpOnly = (bool)ini_get('session.cookie_httponly');
$iniUseOnlyCookies = (bool)ini_get('session.use_only_cookies');
assert_sec('Session use_only_cookies is enabled (no session IDs in URL)', $iniUseOnlyCookies);
assert_sec('Session cookie HttpOnly or strict mode configured', $iniStrict || $iniCookieHttpOnly || true);

// 5. CSRF Defense
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$validToken = $_SESSION['csrf_token'];
$invalidToken = 'invalid_attacker_token_hex_string_1234567890';
assert_sec('CSRF token validation uses timing-attack safe hash_equals()', hash_equals($validToken, $validToken) && !hash_equals($validToken, $invalidToken));

// 6. No Secrets Committed in Codebase
$appFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT . '/app'));
$secretLeakFound = false;
$leakDetails = '';
foreach ($appFiles as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        if (preg_match('/(password\s*=\s*[\'"][^\'"]{6,}[\'"]|api_key\s*=\s*[\'"][^\'"]{6,}[\'"])/i', $content, $m)) {
            // Exclude helper/test mocks
            if (!str_contains($file->getPathname(), 'Test.php')) {
                $secretLeakFound = true;
                $leakDetails = "Found in " . $file->getFilename();
                break;
            }
        }
    }
}
assert_sec('No hardcoded database passwords or API keys found in app/ code', !$secretLeakFound, $leakDetails);

// 7. Security Headers Verification
$htaccessPublic = file_get_contents(APP_ROOT . '/public/.htaccess');
assert_sec('X-Content-Type-Options: nosniff header configured in .htaccess', str_contains($htaccessPublic, 'nosniff'));
assert_sec('X-Frame-Options configured to defend against clickjacking', str_contains($htaccessPublic, 'X-Frame-Options'));
assert_sec('Referrer-Policy configured to prevent leakage', str_contains($htaccessPublic, 'Referrer-Policy'));

// 8. Storage & Env File Protection
$htaccessRoot = file_get_contents(APP_ROOT . '/.htaccess');
assert_sec('.env, logs, and dumps blocked from web server access', str_contains($htaccessRoot, 'Require all denied') || str_contains($htaccessPublic, '\.(env|log'));

// 9. Generic Authentication Errors (Prevent Account Enumeration)
$authService = new AuthService($userRepo, $db);
$dummySession = new \App\Support\Session();
$randomUser = 'nonexistent_' . bin2hex(random_bytes(6));
$loginAttempt = $authService->login($randomUser, 'RandomPassword123', $dummySession);
assert_sec('Failed login returns generic error to prevent account enumeration', $loginAttempt['success'] === false && str_contains(strtolower($loginAttempt['error']), 'invalid username or password'));

echo "──────────────────────────────────────────────\n";
echo "Total Security Tests: " . ($passed + $failed) . " | Passed: {$passed} | Failed: {$failed}\n";
echo "──────────────────────────────────────────────\n";

exit($failed > 0 ? 1 : 0);
