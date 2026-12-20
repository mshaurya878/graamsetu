<?php
/**
 * GraamSetu - Database Migration Runner
 *
 * Reads SQL migration files from database/migrations/ in filename order,
 * tracks which have already been applied, and runs any pending ones.
 *
 * Usage:
 *   C:\xampp\php\php.exe scripts/migrate.php
 *   C:\xampp\php\php.exe scripts/migrate.php --rollback   (documented; not yet implemented)
 *
 * Migration file naming convention:
 *   YYYY_MM_DD_HHMMSS_description.sql
 *   e.g. 2024_01_15_120000_create_users_table.sql
 *
 * @package GraamSetu
 */

declare(strict_types=1);

// ─── 1. ENFORCE CLI-ONLY EXECUTION ───────────────────────────────────────────
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "This script may only be run from the command line.\n";
    exit(1);
}

// ─── 2. PARSE CLI FLAGS ───────────────────────────────────────────────────────
$rollback = in_array('--rollback', $argv ?? [], true);

// ─── 3. BOOTSTRAP ────────────────────────────────────────────────────────────
define('GRAAMSETU_ROOT', dirname(__DIR__));

$envFile = GRAAMSETU_ROOT . '/.env';
if (!file_exists($envFile)) {
    fwrite(STDERR, "❌  .env file not found. Copy .env.example to .env first.\n");
    exit(1);
}

/**
 * Parse a simple KEY=VALUE .env file into $_ENV.
 */
function loadEnv(string $path): void
{
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

loadEnv($envFile);

// ─── 4. DATABASE CONNECTION ───────────────────────────────────────────────────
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
if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
    fwrite(STDERR, "❌  Invalid DB_NAME format in .env.\n");
    exit(1);
}
$dbUser = $requireEnv('DB_USER');
$dbPass = $requireEnv('DB_PASS');

echo "──────────────────────────────────────────────\n";
echo " GraamSetu · Migration Runner\n";
echo "──────────────────────────────────────────────\n\n";

try {
    // Connect without DB first to allow creation
    $dsn = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Create and select DB
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbName}`");
    echo "✅  Connected to `{$dbName}` on {$dbHost}:{$dbPort}\n\n";
} catch (PDOException $e) {
    fwrite(STDERR, "❌  Database connection failed: " . $e->getMessage() . "\n");
    exit(1);
}

// ─── 5. ROLLBACK NOTICE ───────────────────────────────────────────────────────
if ($rollback) {
    echo "⚠️   --rollback flag detected.\n";
    echo "    Automatic rollback is not yet fully implemented.\n";
    echo "    To roll back manually:\n";
    echo "    1. Identify the last migration in the `migrations` table.\n";
    echo "    2. Manually execute the corresponding rollback SQL.\n";
    echo "    3. DELETE FROM migrations WHERE migration_file = '<filename>';\n\n";
    echo "    Future versions of GraamSetu will support down() migration files.\n";
    exit(0);
}

// ─── 6. ENSURE MIGRATIONS TRACKING TABLE EXISTS ───────────────────────────────
try {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS migrations (
            id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
            migration_file VARCHAR(255)     NOT NULL,
            executed_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
            checksum       VARCHAR(64)      NULL COMMENT 'SHA-256 of the SQL file at time of execution',
            PRIMARY KEY (id),
            UNIQUE KEY uq_migration_file (migration_file)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
} catch (PDOException $e) {
    fwrite(STDERR, "❌  Could not create migrations table: " . $e->getMessage() . "\n");
    exit(1);
}

// ─── 7. DISCOVER MIGRATION FILES ─────────────────────────────────────────────
$migrationsDir = GRAAMSETU_ROOT . '/database/migrations';

if (!is_dir($migrationsDir)) {
    echo "ℹ️   No migrations directory found at: {$migrationsDir}\n";
    echo "    Create the directory and add .sql files to run migrations.\n";
    exit(0);
}

$files = glob($migrationsDir . '/*.sql');
if ($files === false || count($files) === 0) {
    echo "ℹ️   No .sql migration files found in {$migrationsDir}\n";
    exit(0);
}

// Sort alphabetically (filename convention ensures chronological order)
sort($files);

// ─── 8. FETCH ALREADY-EXECUTED MIGRATIONS ────────────────────────────────────
try {
    $stmt = $pdo->query("SELECT migration_file FROM migrations");
    $executed = array_column($stmt->fetchAll(), 'migration_file');
} catch (PDOException $e) {
    fwrite(STDERR, "❌  Could not read migrations table: " . $e->getMessage() . "\n");
    exit(1);
}

// ─── 9. RUN PENDING MIGRATIONS ───────────────────────────────────────────────
$pendingCount = 0;
$errorCount   = 0;
$skipCount    = 0;

foreach ($files as $filePath) {
    $filename = basename($filePath);

    if (in_array($filename, $executed, true)) {
        echo "⏭️   Skipped  : {$filename} (already applied)\n";
        $skipCount++;
        continue;
    }

    $pendingCount++;
    $sql      = file_get_contents($filePath);
    $checksum = hash('sha256', $sql);

    if ($sql === false || trim($sql) === '') {
        echo "⚠️   Empty    : {$filename} — skipping\n";
        continue;
    }

    echo "🔄  Migrating: {$filename} … ";

    try {
        // Execute the full SQL file (may contain multiple statements)
        $pdo->exec($sql);

        // Record as executed
        $ins = $pdo->prepare(
            "INSERT INTO migrations (migration_file, executed_at, checksum)
             VALUES (:file, NOW(), :checksum)"
        );
        $ins->execute([
            ':file'     => $filename,
            ':checksum' => $checksum,
        ]);

        echo "✅  Done\n";
    } catch (PDOException $e) {
        echo "❌  Error\n";
        fwrite(STDERR, "    Error detail: " . $e->getMessage() . "\n");
        $errorCount++;
        // Continue running remaining migrations (fail-fast can be added later)
    }
}

// ─── 10. SUMMARY ─────────────────────────────────────────────────────────────
echo "\n──────────────────────────────────────────────\n";
echo "Migration complete.\n";
echo "  Applied  : {$pendingCount}\n";
echo "  Skipped  : {$skipCount}\n";
echo "  Errors   : {$errorCount}\n";
echo "──────────────────────────────────────────────\n";

exit($errorCount > 0 ? 1 : 0);
