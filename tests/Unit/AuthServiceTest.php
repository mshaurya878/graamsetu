<?php
/**
 * GraamSetu — Unit Test Suite
 * Tests core authentication logic, helpers, lockout calculation, and validation rules.
 *
 * Run with: D:\xampp\php\php.exe tests\Unit\AuthServiceTest.php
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
$errors = [];

function assert_test(string $name, bool $condition, string $details = ''): void {
    global $passed, $failed, $errors;
    if ($condition) {
        $passed++;
        echo "  ✅  PASS: {$name}\n";
    } else {
        $failed++;
        $errors[] = "FAIL: {$name} - {$details}";
        echo "  ❌  FAIL: {$name} ({$details})\n";
    }
}

echo "──────────────────────────────────────────────\n";
echo " GraamSetu · Unit Test Suite\n";
echo "──────────────────────────────────────────────\n";

// 1. Password Hashing & Verification
$raw = 'SuperSecretP@ssw0rd123';
$hash = password_hash($raw, PASSWORD_DEFAULT);
assert_test('Password hashing produces valid bcrypt hash', str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$') || str_starts_with($hash, '$2b$'));
assert_test('Password verify succeeds with correct raw password', password_verify($raw, $hash));
assert_test('Password verify rejects incorrect raw password', !password_verify('WrongPassword999', $hash));

// 2. Reference Number Generation
$ref = generate_reference_number();
assert_test('Reference number format matches GS-YYYY-XXXXXXXX', (bool)preg_match('/^GS-\d{4}-[A-Z0-9]{8}$/', $ref), "Generated: {$ref}");

// 3. Slug Generation
$slug = generate_slug('Healthcare & Primary Medical Centers!');
assert_test('Slug generator converts text to clean URL slug', $slug === 'healthcare-primary-medical-centers', "Generated: {$slug}");

// 4. UUID v4 Generation
$uuid = generate_uuid();
assert_test('UUID generator produces valid RFC 4122 v4 UUID', (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid), "Generated: {$uuid}");

// 5. CSRF Token
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$token1 = csrf_token();
assert_test('CSRF token is non-empty 64-char hex string', strlen($token1) === 64, "Length: " . strlen($token1));

// 6. XSS Escaping and Sanitization
$xssPayload = '<script>alert("XSS")</script>& "test"';
$escaped = escape($xssPayload);
assert_test('escape() neutralizes HTML script tags & special characters', !str_contains($escaped, '<script>') && str_contains($escaped, '&lt;script&gt;') && str_contains($escaped, '&quot;'), "Escaped: {$escaped}");

$sanitized = sanitize_string('<b>Bold</b> <a href="http://evil.com">Link</a>');
assert_test('sanitize_string() strips HTML markup tags completely', $sanitized === 'Bold Link', "Sanitized: {$sanitized}");

// 7. Lockout Duration Rules (Exact 3-failures/5-min and next 3-failures/1-hour)
$db = Database::getConnection();
$userRepo = new UserRepository($db);
$authService = new AuthService($userRepo, $db);

$level1Duration = $authService->getLockoutDuration(1);
assert_test('Lockout Level 1 duration is exactly 300 seconds (5 minutes)', $level1Duration === 300, "Got: {$level1Duration}");

$level2Duration = $authService->getLockoutDuration(2);
assert_test('Lockout Level 2 duration is exactly 3600 seconds (1 hour)', $level2Duration === 3600, "Got: {$level2Duration}");

$level3Duration = $authService->getLockoutDuration(3);
assert_test('Lockout Level 3 progressive duration is 7200 seconds (2 hours)', $level3Duration === 7200, "Got: {$level3Duration}");

// 8. Registration Input Validation
$shortUserErrors = $authService->validateRegistrationData([
    'username'  => 'ab',
    'email'     => 'test@example.com',
    'full_name' => 'Valid Name',
    'password'  => 'LongEnoughP@ss123',
]);
assert_test('Registration rejects username shorter than 3 characters', isset($shortUserErrors['username']));

$invalidEmailErrors = $authService->validateRegistrationData([
    'username'  => 'valid_username',
    'email'     => 'not-an-email',
    'full_name' => 'Valid Name',
    'password'  => 'LongEnoughP@ss123',
]);
assert_test('Registration rejects invalid email format', isset($invalidEmailErrors['email']));

$shortPassErrors = $authService->validateRegistrationData([
    'username'  => 'valid_user',
    'email'     => 'user@example.com',
    'full_name' => 'Valid Name',
    'password'  => '123456789', // 9 chars (min 10)
]);
assert_test('Registration rejects password shorter than 10 characters', isset($shortPassErrors['password']));

// 9. Pagination Calculation
$pag1 = paginate(100, 10, 1);
assert_test('Pagination calculates 10 pages for 100 items at 10/page', $pag1['totalPages'] === 10 && $pag1['hasNext'] === true);

$pagLast = paginate(95, 10, 10);
assert_test('Pagination correctly marks hasNext=false on final page', $pagLast['hasNext'] === false && $pagLast['totalPages'] === 10);

echo "──────────────────────────────────────────────\n";
echo "Total Tests: " . ($passed + $failed) . " | Passed: {$passed} | Failed: {$failed}\n";
echo "──────────────────────────────────────────────\n";

exit($failed > 0 ? 1 : 0);
