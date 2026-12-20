<?php
/**
 * GraamSetu — First-Run Administrator Setup Script
 *
 * PURPOSE : Creates the initial admin account on a fresh installation.
 * SECURITY: CLI-only. Never run this script via a web browser.
 *
 * Supports interactive password prompt OR --generate-password flag.
 *
 * Usage:
 *   C:\xampp\php\php.exe scripts/setup.php
 *   C:\xampp\php\php.exe scripts/setup.php --generate-password
 *
 * @package GraamSetu
 */

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "This script may only be run from the command line.\n";
    exit(1);
}

define('GRAAMSETU_ROOT', dirname(__DIR__));

$envFile = GRAAMSETU_ROOT . '/.env';
if (!file_exists($envFile)) {
    fwrite(STDERR, "❌  .env file not found at: {$envFile}\n");
    fwrite(STDERR, "    Copy .env.example to .env and fill in your values first.\n");
    exit(1);
}

// Load .env
$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
        continue;
    }
    [$key, $value] = explode('=', $line, 2);
    $key = trim($key);
    $value = trim($value);
    if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
        (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
        $value = substr($value, 1, -1);
    }
    if (!array_key_exists($key, $_ENV)) {
        $_ENV[$key] = $value;
        putenv("{$key}={$value}");
    }
}

$requireEnv = static function (string $key): string {
    $val = $_ENV[$key] ?? '';
    if (trim((string) $val) === '') {
        fwrite(STDERR, "❌  Missing or empty required .env variable: {$key}\n");
        exit(1);
    }
    return (string) $val;
};

$dbHost = $requireEnv('DB_HOST');
$dbPort = $requireEnv('DB_PORT');
$dbName = $requireEnv('DB_NAME');
$dbUser = $requireEnv('DB_USER');
$dbPass = $requireEnv('DB_PASS');

echo "──────────────────────────────────────────────\n";
echo " GraamSetu · First-Run Administrator Setup\n";
echo "──────────────────────────────────────────────\n\n";

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    echo "✅  Database server connected ({$dbHost}:{$dbPort})\n";
} catch (PDOException $e) {
    fwrite(STDERR, "❌  Cannot connect to database: " . $e->getMessage() . "\n");
    exit(1);
}

// Check setup_complete flag
try {
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'setup_complete' LIMIT 1");
    $stmt->execute();
    $row = $stmt->fetch();
    if ($row && $row['setting_value'] === '1') {
        echo "🔒  Setup already complete. Exiting safely.\n";
        echo "    To re-run, set setup_complete = '0' in site_settings table.\n";
        exit(0);
    }
} catch (PDOException $e) {
    // continue if table doesn't have the setting
}

// Check for existing admin users
try {
    $stmt = $pdo->query(
        "SELECT COUNT(*) AS cnt FROM users u
         INNER JOIN user_roles ur ON ur.user_id = u.id
         INNER JOIN roles r ON r.id = ur.role_id
         WHERE r.name = 'admin'"
    );
    $row = $stmt->fetch();
    if ($row && (int)$row['cnt'] > 0) {
        echo "🔒  An admin account already exists. Exiting safely.\n";
        exit(0);
    }
} catch (PDOException $e) {
    // proceed
}

const ADMIN_USERNAME = 'shaurya_mishra';
const ADMIN_EMAIL    = 'mishrashaurya556@gmail.com';
const ADMIN_FULLNAME = 'Shaurya Mishra';

$autoGenerate = in_array('--generate-password', $argv ?? [], true);
$rawPassword = '';
$isGenerated = false;

if ($autoGenerate) {
    // Generate a strong, secure random password (16 characters, high entropy)
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$%&*';
    $rawPassword = '';
    for ($i = 0; $i < 16; $i++) {
        $rawPassword .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $isGenerated = true;
} else {
    echo "Enter a password for the admin account (min 10 characters).\n";
    if (isset($argv[1]) && !str_starts_with($argv[1], '--')) {
        $rawPassword = $argv[1];
    } else {
        echo "Password: ";
        $rawPassword = rtrim((string)fgets(STDIN));
    }

    if (strlen($rawPassword) < 10) {
        fwrite(STDERR, "❌  Password must be at least 10 characters long.\n");
        exit(1);
    }
}

$passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);

// Generate UUID v4
$data = random_bytes(16);
$data[6] = chr((ord($data[6]) & 0x0F) | 0x40);
$data[8] = chr((ord($data[8]) & 0x3F) | 0x80);
$publicId = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));

try {
    $pdo->beginTransaction();

    // Check if user exists already
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1");
    $stmt->execute([':u' => ADMIN_USERNAME, ':e' => ADMIN_EMAIL]);
    $existing = $stmt->fetch();

    if ($existing) {
        $userId = (int)$existing['id'];
        $stmt = $pdo->prepare("UPDATE users SET password_hash = :p, status = 'active', password_changed_at = NOW(), updated_at = NOW() WHERE id = :id");
        $stmt->execute([':p' => $passwordHash, ':id' => $userId]);
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO users
                (public_id, username, email, password_hash, full_name, status,
                 email_verified_at, password_changed_at, created_at, updated_at)
             VALUES
                (:public_id, :username, :email, :password_hash, :full_name, 'active',
                 NOW(), NOW(), NOW(), NOW())"
        );
        $stmt->execute([
            ':public_id'     => $publicId,
            ':username'      => ADMIN_USERNAME,
            ':email'         => ADMIN_EMAIL,
            ':password_hash' => $passwordHash,
            ':full_name'     => ADMIN_FULLNAME,
        ]);
        $userId = (int)$pdo->lastInsertId();
    }

    // Role ID for admin
    $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = 'admin' LIMIT 1");
    $stmt->execute();
    $role = $stmt->fetch();
    $adminRoleId = (int)$role['id'];

    // Assign role
    $stmt = $pdo->prepare("INSERT IGNORE INTO user_roles (user_id, role_id, assigned_at) VALUES (:u, :r, NOW())");
    $stmt->execute([':u' => $userId, ':r' => $adminRoleId]);

    // Mark setup complete
    $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value, is_public) VALUES ('setup_complete', '1', 0) ON DUPLICATE KEY UPDATE setting_value = '1'");
    $stmt->execute();

    // Audit log
    $metadata = json_encode([
        'event'     => 'admin_account_created',
        'username'  => ADMIN_USERNAME,
        'email'     => ADMIN_EMAIL,
        'public_id' => $publicId,
        'method'    => $isGenerated ? 'auto_generated' : 'manual_cli',
    ], JSON_THROW_ON_ERROR);

    $stmtAudit = $pdo->prepare(
        "INSERT INTO audit_logs (actor_user_id, action, resource_type, resource_id, metadata, request_id, created_at)
         VALUES (:actor, 'setup_admin_created', 'user', :res_id, :meta, :req_id, NOW())"
    );
    $stmtAudit->execute([
        ':actor'  => $userId,
        ':res_id' => (string)$userId,
        ':meta'   => $metadata,
        ':req_id' => $publicId,
    ]);

    $pdo->commit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "❌  Database error: " . $e->getMessage() . "\n");
    exit(1);
}

echo "\n──────────────────────────────────────────────\n";
echo "✅  Admin account successfully initialized!\n";
echo "    Full Name: " . ADMIN_FULLNAME . "\n";
echo "    Username : " . ADMIN_USERNAME . "\n";
echo "    Email    : " . ADMIN_EMAIL . "\n";
echo "    Role     : admin\n";

if ($isGenerated) {
    echo "\n⚠️  INITIAL GENERATED PASSWORD (SHOWN ONCE — COPY NOW):\n";
    echo "    ┌────────────────────────────────────────┐\n";
    echo "    │  " . str_pad($rawPassword, 38, ' ') . "│\n";
    echo "    └────────────────────────────────────────┘\n";
    echo "    Note: This plaintext password is NOT stored anywhere.\n";
    echo "    Only its bcrypt hash has been stored in the database.\n";
}

echo "\n🔑  Next steps:\n";
echo "    1. Access the web interface at: http://localhost/graamsetu/public/login\n";
echo "    2. Sign in with username: " . ADMIN_USERNAME . "\n";
echo "    3. Change your password immediately in Account Settings.\n";
echo "──────────────────────────────────────────────\n";

unset($rawPassword, $passwordHash);
exit(0);
