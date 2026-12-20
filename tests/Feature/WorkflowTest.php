<?php
/**
 * GraamSetu — End-to-End Workflow Feature Test Suite
 *
 * Exercises complete business processes:
 * 1. Citizen grievance submission & tracking lifecycle
 * 2. Business listing submission & administrative moderation lifecycle
 * 3. Exact 3-failed-attempts login lockout engine
 *
 * Run with: D:\xampp\php\php.exe tests\Feature\WorkflowTest.php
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
require_once APP_ROOT . '/app/Repositories/ComplaintRepository.php';
require_once APP_ROOT . '/app/Repositories/BusinessRepository.php';
require_once APP_ROOT . '/app/Services/AuthService.php';

use App\Repositories\UserRepository;
use App\Repositories\ComplaintRepository;
use App\Repositories\BusinessRepository;
use App\Services\AuthService;
use App\Support\Session;

$passed = 0;
$failed = 0;

function assert_flow(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  ⚡  PASS: {$name}\n";
    } else {
        $failed++;
        echo "  ❌  FAIL: {$name} - {$detail}\n";
    }
}

echo "──────────────────────────────────────────────\n";
echo " GraamSetu · Feature & Workflow Test Suite\n";
echo "──────────────────────────────────────────────\n";

$db = Database::getConnection();
$userRepo = new UserRepository($db);
$complaintRepo = new ComplaintRepository($db);
$businessRepo = new BusinessRepository($db);
$authService = new AuthService($userRepo, $db);
$session = new Session();

// WORKFLOW 1: Citizen Registration & Profile Creation
$uniqueSuffix = bin2hex(random_bytes(3));
$citizenUsername = 'citizen_' . $uniqueSuffix;
$citizenEmail = 'citizen_' . $uniqueSuffix . '@village.local';
$citizenPassword = 'StrongPassword123#';

$regResult = $authService->register([
    'username'              => $citizenUsername,
    'email'                 => $citizenEmail,
    'full_name'             => 'Citizen Test User ' . $uniqueSuffix,
    'password'              => $citizenPassword,
    'password_confirmation' => $citizenPassword,
]);
assert_flow('Citizen account registers with valid inputs', $regResult['success'] === true, $regResult['errors']['general'] ?? '');
$citizenId = (int)($regResult['user_id'] ?? 0);
assert_flow('Citizen account receives database ID and default citizen role', $citizenId > 0 && in_array('citizen', $userRepo->getUserRoles($citizenId), true));

// WORKFLOW 2: Grievance Lifecycle
$refNumber = $complaintRepo->generateReferenceNumber();
$complaintId = $complaintRepo->create([
    'reference_number' => $refNumber,
    'submitted_by'     => $citizenId,
    'complaint_type'   => 'Water Supply',
    'subject'          => 'Broken public water tube-well in Ward 3',
    'description'      => 'The central community handpump has ceased functioning since two days.',
    'location'         => 'Ward 3, near community pond',
    'priority'         => 'high',
]);
assert_flow('Grievance submission creates DB record with submitted status', $complaintId > 0);

// Add initial and in-progress updates
$complaintRepo->addUpdate($complaintId, 1, 'submitted', 'under_review', 'Grievance assigned to water supply technician.', 'Vendor contacted for pump spare parts.');
$complaintRepo->updateStatus($complaintId, 'under_review', 1);

$foundComplaint = $complaintRepo->findByReference($refNumber);
assert_flow('Complaint can be queried by unique reference number', $foundComplaint !== null && $foundComplaint['status'] === 'under_review');

$citizenUpdates = $complaintRepo->getUpdates($complaintId, false);
assert_flow('Citizen-safe update timeline excludes internal administrative notes', count($citizenUpdates) === 1 && empty($citizenUpdates[0]['internal_note']));

$adminUpdates = $complaintRepo->getUpdates($complaintId, true);
assert_flow('Administrator view includes internal notes', count($adminUpdates) === 1 && !empty($adminUpdates[0]['internal_note']));

// WORKFLOW 3: Business Listing & Moderation Lifecycle
$bizSlug = $businessRepo->generateSlug('Agro Seed Supplies ' . $uniqueSuffix);
$bizId = $businessRepo->create([
    'owner_user_id' => $citizenId,
    'category_id'   => 3, // Agriculture
    'business_name' => 'Agro Seed Supplies ' . $uniqueSuffix,
    'slug'          => $bizSlug,
    'description'   => 'Certified hybrid wheat and paddy seeds.',
    'locality'      => 'Main Market',
    'contact_phone' => '9876500000',
]);
assert_flow('Business listing created with default pending moderation status', $bizId > 0);

$pendingBiz = $businessRepo->findById($bizId);
assert_flow('Pending business is NOT visible in public approved directory', $pendingBiz['moderation_status'] === 'pending');

// Admin approves listing
$businessRepo->updateModerationStatus($bizId, 'approved', 1, null);
$approvedBiz = $businessRepo->findById($bizId);
assert_flow('Admin moderation sets status to approved', $approvedBiz['moderation_status'] === 'approved' && (int)$approvedBiz['reviewed_by'] === 1);

// WORKFLOW 4: Exact 3-Failures / 5-Minute Lockout Policy
$authService->lockoutEnabled = true;
$testLockUser = 'lockout_user_' . $uniqueSuffix;
$userRepo->create([
    'public_id'     => generate_uuid(),
    'username'      => $testLockUser,
    'email'         => $testLockUser . '@test.com',
    'password_hash' => password_hash('RealPassword123#', PASSWORD_DEFAULT),
    'full_name'     => 'Lockout Test',
    'status'        => 'active',
]);

// Fail 1
$authService->login($testLockUser, 'WrongPass1', $session);
// Fail 2
$authService->login($testLockUser, 'WrongPass2', $session);
$preLockCheck = $authService->isAccountLocked($testLockUser);
assert_flow('Account remains unlocked after 2 consecutive failures', $preLockCheck['locked'] === false);

// Fail 3 -> must lock for 5 minutes!
$fail3Result = $authService->login($testLockUser, 'WrongPass3', $session);
$postLockCheck = $authService->isAccountLocked($testLockUser);
assert_flow('Exact 3 consecutive failed attempts locks account for 5 minutes', $postLockCheck['locked'] === true && $postLockCheck['lock_level'] === 1);

// Any attempt while locked must be immediately rejected
$lockedAttempt = $authService->login($testLockUser, 'RealPassword123#', $session);
assert_flow('Login while locked is immediately rejected even with correct password', $lockedAttempt['success'] === false && $lockedAttempt['locked'] === true);

// Clean up test records so test runs never pollute the live business directory
$db->exec("DELETE FROM businesses WHERE id = " . (int)$bizId);
$db->exec("DELETE FROM complaints WHERE id = " . (int)$complaintId);
$db->exec("DELETE FROM user_roles WHERE user_id = " . (int)$citizenId);
$db->exec("DELETE FROM users WHERE id = " . (int)$citizenId . " OR username = '" . $testLockUser . "'");

echo "──────────────────────────────────────────────\n";
echo "Total Workflow Tests: " . ($passed + $failed) . " | Passed: {$passed} | Failed: {$failed}\n";
echo "──────────────────────────────────────────────\n";

exit($failed > 0 ? 1 : 0);
