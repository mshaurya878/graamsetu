<?php
/**
 * GraamSetu - Environment Verification Script
 *
 * Checks that the server environment meets all requirements to run GraamSetu.
 * Exits with code 0 if all checks pass, or 1 if any check fails.
 *
 * Usage:
 *   C:\xampp\php\php.exe scripts/verify_environment.php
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

define('GRAAMSETU_ROOT', dirname(__DIR__));

// ─── 2. HELPERS ──────────────────────────────────────────────────────────────

/** Overall pass/fail tracker */
$allPassed = true;

/**
 * Print a single check result line.
 *
 * @param string $label   Human-readable name of the check
 * @param bool   $passed  Whether the check passed
 * @param string $detail  Optional extra detail shown on failure
 */
function printCheck(string $label, bool $passed, string $detail = ''): void
{
    global $allPassed;
    $icon = $passed ? '✅' : '❌';
    $line = sprintf("  %s  %-52s", $icon, $label);
    if (!$passed) {
        $allPassed = false;
        $line     .= $detail !== '' ? " → {$detail}" : '';
    }
    echo $line . "\n";
}

// ─── 3. LOAD .ENV (for DB credentials) ────────────────────────────────────────
$envFile  = GRAAMSETU_ROOT . '/.env';
$envLoaded = false;

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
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
        }
    }
    $envLoaded = true;
}

// ─── 4. BEGIN CHECKS ─────────────────────────────────────────────────────────
echo "──────────────────────────────────────────────\n";
echo " GraamSetu · Environment Verification\n";
echo "──────────────────────────────────────────────\n\n";

// ── 4a. PHP VERSION ──────────────────────────────────────────────────────────
echo "PHP\n";
$phpVersion    = PHP_VERSION;
$phpVersionOk  = version_compare($phpVersion, '8.0.0', '>=');
printCheck(
    "PHP >= 8.0 (found {$phpVersion})",
    $phpVersionOk,
    $phpVersionOk ? '' : "Upgrade PHP to 8.0 or higher"
);
echo "\n";

// ── 4b. PHP EXTENSIONS ───────────────────────────────────────────────────────
echo "Required PHP Extensions\n";
$requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'openssl'];
foreach ($requiredExtensions as $ext) {
    $loaded = extension_loaded($ext);
    printCheck(
        "ext-{$ext}",
        $loaded,
        $loaded ? '' : "Enable {$ext} in php.ini"
    );
}
echo "\n";

// ── 4c. OPTIONAL BUT RECOMMENDED EXTENSIONS ───────────────────────────────────
echo "Recommended PHP Extensions\n";
$optionalExtensions = ['fileinfo', 'gd', 'curl', 'intl'];
foreach ($optionalExtensions as $ext) {
    $loaded = extension_loaded($ext);
    // These don't affect $allPassed — just informational
    $icon = $loaded ? '✅' : '⚠️ ';
    printf("  %s  %-52s\n", $icon, "ext-{$ext}" . ($loaded ? '' : ' (optional — install if possible)'));
}
echo "\n";

// ── 4d. DATABASE CONNECTIVITY ────────────────────────────────────────────────
echo "Database\n";

$dbHost = trim((string) ($_ENV['DB_HOST'] ?? ''));
$dbPort = trim((string) ($_ENV['DB_PORT'] ?? ''));
$dbName = trim((string) ($_ENV['DB_NAME'] ?? ''));
$dbUser = trim((string) ($_ENV['DB_USER'] ?? ''));
$dbPass = (string) ($_ENV['DB_PASS'] ?? '');

$dbConnected = false;
$dbVersion   = 'unknown';

if (!$envLoaded || $dbHost === '' || $dbPort === '' || $dbName === '' || $dbUser === '' || $dbPass === '') {
    $dbError = 'Missing .env or required DB_HOST/DB_PORT/DB_NAME/DB_USER/DB_PASS values';
} else {
    try {
        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $row       = $pdo->query("SELECT VERSION() AS ver")->fetch(PDO::FETCH_ASSOC);
        $dbVersion = $row['ver'] ?? 'unknown';
        $dbConnected = true;
    } catch (PDOException $e) {
        $dbError = $e->getMessage();
    }
}

printCheck(
    "MariaDB/MySQL connectivity ({$dbHost}:{$dbPort})",
    $dbConnected,
    $dbConnected ? '' : ($dbError ?? 'Connection failed')
);

if ($dbConnected) {
    $versionOk = version_compare($dbVersion, '10.4.0', '>=') || version_compare($dbVersion, '5.7.0', '>=');
    printCheck(
        "DB version >= MariaDB 10.4 / MySQL 5.7 (found {$dbVersion})",
        $versionOk,
        $versionOk ? '' : "Upgrade your database server"
    );
}
echo "\n";

// ── 4e. DIRECTORY EXISTENCE AND WRITABILITY ───────────────────────────────────
echo "Directories\n";
$directories = [
    'storage/logs'     => 'Log files storage',
    'storage/uploads'  => 'User upload storage',
    'storage/private'  => 'Private file storage',
    'storage/sessions' => 'Session file storage',
    'database/migrations' => 'Migration files',
];

foreach ($directories as $relPath => $description) {
    $absPath = GRAAMSETU_ROOT . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    $exists  = is_dir($absPath);

    if (!$exists) {
        // Attempt to create
        $created = @mkdir($absPath, 0755, true);
        if ($created) {
            $exists = true;
            echo "  📁  Created missing directory: {$relPath}\n";
        }
    }

    if ($exists) {
        $writable = is_writable($absPath);
        printCheck(
            "{$relPath} (exists & writable)",
            $writable,
            $writable ? '' : "Run: icacls \"{$absPath}\" /grant Everyone:F"
        );
    } else {
        printCheck(
            "{$relPath} (exists)",
            false,
            "Directory missing and could not be created"
        );
    }
}
echo "\n";

// ── 4f. CRITICAL FILES ────────────────────────────────────────────────────────
echo "Critical Files\n";

$criticalFiles = [
    '.env'              => 'Environment configuration',
    'public/.htaccess'  => 'Apache URL rewrite rules',
    'config/app.php'    => 'Application configuration',
];

foreach ($criticalFiles as $relPath => $description) {
    $absPath = GRAAMSETU_ROOT . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    $exists  = file_exists($absPath);
    printCheck(
        "{$relPath} ({$description})",
        $exists,
        $exists ? '' : "File is missing — see README.md for setup"
    );
}
echo "\n";

// ── 4g. APACHE MOD_REWRITE (best-effort detection) ───────────────────────────
echo "Web Server\n";
$apacheModRewrite = function_exists('apache_get_modules')
    ? in_array('mod_rewrite', apache_get_modules(), true)
    : null; // Cannot detect when running from CLI

if ($apacheModRewrite === null) {
    echo "  ⚠️   mod_rewrite status cannot be detected from CLI — verify manually\n";
} else {
    printCheck(
        "Apache mod_rewrite enabled",
        $apacheModRewrite,
        $apacheModRewrite ? '' : "Enable mod_rewrite in httpd.conf"
    );
}
echo "\n";

// ─── 5. SUMMARY ──────────────────────────────────────────────────────────────
echo "──────────────────────────────────────────────\n";
if ($allPassed) {
    echo "✅  All checks passed. Environment is ready.\n";
    echo "    Next step: C:\\xampp\\php\\php.exe scripts\\migrate.php\n";
} else {
    echo "❌  One or more checks failed. Fix the issues above before continuing.\n";
}
echo "──────────────────────────────────────────────\n";

exit($allPassed ? 0 : 1);
