<?php
/**
 * GraamSetu — Database Integration Test Suite
 *
 * Verifies relational database integrity, foreign key constraints,
 * unique index enforcement, transaction boundaries, and seed data.
 *
 * Run with: D:\xampp\php\php.exe tests\Integration\DatabaseTest.php
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 2));
require_once APP_ROOT . '/config/database.php';

$passed = 0;
$failed = 0;

function assert_db(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  🗄️  PASS: {$name}\n";
    } else {
        $failed++;
        echo "  ❌  FAIL: {$name} - {$detail}\n";
    }
}

echo "──────────────────────────────────────────────\n";
echo " GraamSetu · Database Integration Test Suite\n";
echo "──────────────────────────────────────────────\n";

$db = Database::getConnection();

// 1. Database Connection & Engine
$ver = $db->query("SELECT VERSION()")->fetchColumn();
assert_db('MariaDB/MySQL connection active', $ver !== false, "Version: " . ($ver ?: 'none'));

// 2. Roles Seed Integrity
$roles = $db->query("SELECT name FROM roles ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
assert_db('Standard RBAC roles exist (citizen, business_owner, admin)', in_array('citizen', $roles, true) && in_array('business_owner', $roles, true) && in_array('admin', $roles, true));

// 3. Categories & Services Seed Integrity
$catCount = (int)$db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
assert_db('Core service categories seeded (at least 6)', $catCount >= 6, "Found: {$catCount}");

$srvCount = (int)$db->query("SELECT COUNT(*) FROM services")->fetchColumn();
assert_db('Default services seeded (at least 18)', $srvCount >= 18, "Found: {$srvCount}");

// 4. Unique Username Constraint
$stmt = $db->prepare("SELECT id FROM users WHERE username = 'shaurya_mishra' LIMIT 1");
$stmt->execute();
$hasAdmin = (bool)$stmt->fetch();
assert_db('Initial administrator user present in users table', $hasAdmin);

$duplicateInsertBlocked = false;
try {
    $db->prepare("INSERT INTO users (public_id, username, email, password_hash, full_name, created_at) VALUES ('dup-uuid', 'shaurya_mishra', 'new_unique_email@test.com', 'hash', 'Dup Name', NOW())")->execute();
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $duplicateInsertBlocked = true;
    }
}
assert_db('Database enforces UNIQUE constraint on username', $duplicateInsertBlocked);

// 5. Unique Email Constraint
$duplicateEmailBlocked = false;
$existingEmail = $db->query("SELECT email FROM users WHERE id = 1")->fetchColumn() ?: 'mishrashaury556@gmail.com';
try {
    $db->prepare("INSERT INTO users (public_id, username, email, password_hash, full_name, created_at) VALUES ('dup-uuid2', 'unique_user_998', :email, 'hash', 'Dup Name', NOW())")->execute([':email' => $existingEmail]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $duplicateEmailBlocked = true;
    }
}
assert_db('Database enforces UNIQUE constraint on email', $duplicateEmailBlocked);

// 6. Foreign Key Constraint Enforcement
$fkBlocked = false;
try {
    // Attempt inserting business with non-existent owner_user_id 999999
    $db->prepare("INSERT INTO businesses (owner_user_id, category_id, business_name, slug, created_at) VALUES (999999, 1, 'Fake Biz', 'fake-biz', NOW())")->execute();
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $fkBlocked = true;
    }
}
assert_db('Foreign key constraints reject orphaned references (invalid owner ID)', $fkBlocked);

// 7. Transaction Rollback Integrity
$db->beginTransaction();
$testSlug = 'trans-test-' . bin2hex(random_bytes(4));
$db->prepare("INSERT INTO categories (name, slug, created_at) VALUES ('Trans Test', :s, NOW())")->execute([':s' => $testSlug]);
$db->rollBack();

$checkStmt = $db->prepare("SELECT id FROM categories WHERE slug = :s");
$checkStmt->execute([':s' => $testSlug]);
assert_db('Database transactions reliably roll back on failure without leaving phantom rows', $checkStmt->fetch() === false);

// 8. Migrations Table Tracking
$migCount = (int)$db->query("SELECT COUNT(*) FROM migrations")->fetchColumn();
assert_db('Migrations tracking table records executed migrations', $migCount >= 2, "Found: {$migCount}");

echo "──────────────────────────────────────────────\n";
echo "Total Database Tests: " . ($passed + $failed) . " | Passed: {$passed} | Failed: {$failed}\n";
echo "──────────────────────────────────────────────\n";

exit($failed > 0 ? 1 : 0);
