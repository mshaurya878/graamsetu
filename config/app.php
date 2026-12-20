<?php
/**
 * GraamSetu — Application Configuration Loader
 *
 * Reads the .env file from the project root (one level above config/),
 * parses KEY=VALUE pairs, and returns a structured configuration array.
 *
 * Constants defined here:
 *   APP_ROOT     – absolute path to the project root directory
 *   APP_PUBLIC   – absolute path to the public/ directory
 *   APP_STORAGE  – absolute path to the storage/ directory
 *   APP_VIEWS    – absolute path to the app/Views/ directory
 *   APP_LOGS     – absolute path to the storage/logs/ directory
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// 1. Define project-wide path constants
// ---------------------------------------------------------------------------

/** Project root: one directory above this config/ file */
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

if (!defined('APP_PUBLIC')) {
    define('APP_PUBLIC', APP_ROOT . DIRECTORY_SEPARATOR . 'public');
}

if (!defined('APP_STORAGE')) {
    define('APP_STORAGE', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
}

if (!defined('APP_VIEWS')) {
    define('APP_VIEWS', APP_ROOT . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views');
}

if (!defined('APP_LOGS')) {
    define('APP_LOGS', APP_STORAGE . DIRECTORY_SEPARATOR . 'logs');
}

// ---------------------------------------------------------------------------
// 2. Parse the .env file
// ---------------------------------------------------------------------------

/**
 * Parses a .env file and populates $_ENV / putenv().
 *
 * Rules:
 *  - Lines beginning with '#' (optionally preceded by whitespace) are comments.
 *  - Blank / whitespace-only lines are skipped.
 *  - Values may be wrapped in single or double quotes (stripped).
 *  - Inline comments after a bare value are NOT stripped (keep it simple & safe).
 *
 * @param string $filePath Absolute path to the .env file.
 * @return array<string, string> Parsed key-value pairs.
 */
if (!function_exists('_graamsetu_parse_env')) {
function _graamsetu_parse_env(string $filePath): array
{
    if (!is_file($filePath) || !is_readable($filePath)) {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "[GraamSetu] FATAL: Required .env configuration file is missing or not readable.\n");
        } else {
            http_response_code(500);
            echo 'Configuration error: Application environment file (.env) is missing or unreadable.';
        }
        exit(1);
    }

    $lines  = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $parsed = [];

    foreach ($lines as $line) {
        $line = trim($line);

        // Skip comments and blank lines
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        // Must contain '=' to be a valid pair
        if (!str_contains($line, '=')) {
            continue;
        }

        // Split on the FIRST '=' only (values may contain '=')
        [$key, $value] = explode('=', $line, 2);

        $key   = trim($key);
        $value = trim($value);

        // Strip wrapping quotes (" or ')
        if (
            strlen($value) >= 2
            && (
                (str_starts_with($value, '"') && str_ends_with($value, '"'))
                || (str_starts_with($value, "'") && str_ends_with($value, "'"))
            )
        ) {
            $value = substr($value, 1, -1);
        }

        $parsed[$key] = $value;

        // Also expose via putenv / $_ENV so code can call getenv()
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
    }

    return $parsed;
}
}

// Load .env strictly (no fallback to .env.example)
$_envFilePath = APP_ROOT . DIRECTORY_SEPARATOR . '.env';
$_env = _graamsetu_parse_env($_envFilePath);

if (!function_exists('_env_require')) {
function _env_require(array $env, string $key): string
{
    if (!array_key_exists($key, $env) || trim((string) $env[$key]) === '') {
        $msg = "[GraamSetu] Configuration error: Required .env variable {$key} is missing or empty.";
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $msg . "\n");
        } else {
            http_response_code(500);
            echo "Configuration error: Required environment variable {$key} is missing or empty.";
        }
        exit(1);
    }
    return (string) $env[$key];
}
}

// ---------------------------------------------------------------------------
// 3. Helper: read a parsed .env value with optional default
// ---------------------------------------------------------------------------

/**
 * Returns a value from the parsed .env array, or $default when missing.
 *
 * @param array<string,string> $env
 * @param string               $key
 * @param mixed                $default
 * @return mixed
 */
if (!function_exists('_env_get')) {
function _env_get(array $env, string $key, mixed $default = null): mixed
{
    return array_key_exists($key, $env) && $env[$key] !== '' ? $env[$key] : $default;
}
}

// ---------------------------------------------------------------------------
// 4. Build and return the configuration array
// ---------------------------------------------------------------------------

return [

    // ── Application ────────────────────────────────────────────────────────
    'app' => [
        'name'       => _env_get($_env, 'APP_NAME',       'GraamSetu'),
        'env'        => _env_get($_env, 'APP_ENV',        'production'),
        'debug'      => filter_var(_env_get($_env, 'APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'url'        => rtrim((string) _env_get($_env, 'APP_URL', 'http://localhost/graamsetu/public'), '/'),
        /** Used for CSRF token signing and any symmetric-key operations */
        'secret_key' => _env_require($_env, 'APP_SECRET_KEY'),
    ],

    // ── Database ────────────────────────────────────────────────────────────
    'db' => [
        'host'    => _env_require($_env, 'DB_HOST'),
        'port'    => (int) _env_require($_env, 'DB_PORT'),
        'name'    => _env_require($_env, 'DB_NAME'),
        'user'    => _env_require($_env, 'DB_USER'),
        'pass'    => _env_require($_env, 'DB_PASS'),
        'charset' => 'utf8mb4',
    ],

    // ── Session ─────────────────────────────────────────────────────────────
    'session' => [
        /** Maximum absolute session age in seconds (default 2 h) */
        'lifetime'      => (int) _env_get($_env, 'SESSION_LIFETIME',     '7200'),
        /** Idle (inactivity) timeout in seconds (default 30 min) */
        'idle_timeout'  => (int) _env_get($_env, 'SESSION_IDLE_TIMEOUT', '1800'),
        /** Transmit session cookie only over HTTPS when true */
        'cookie_secure' => filter_var(
            _env_get($_env, 'SESSION_COOKIE_SECURE', 'false'),
            FILTER_VALIDATE_BOOLEAN
        ),
        'cookie_samesite' => _env_get($_env, 'SESSION_COOKIE_SAMESITE', 'Lax'),
    ],

    // ── Mail ─────────────────────────────────────────────────────────────────
    'mail' => [
        'enabled'   => filter_var(_env_get($_env, 'MAIL_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN),
        'host'      => _env_get($_env, 'MAIL_HOST',      ''),
        'port'      => (int) _env_get($_env, 'MAIL_PORT', '587'),
        'user'      => _env_get($_env, 'MAIL_USER',      ''),
        'pass'      => _env_get($_env, 'MAIL_PASS',      ''),
        'from'      => _env_get($_env, 'MAIL_FROM',      'noreply@graamsetu.local'),
        'from_name' => _env_get($_env, 'MAIL_FROM_NAME', 'GraamSetu'),
    ],

    // ── File Uploads ─────────────────────────────────────────────────────────
    'upload' => [
        /** Maximum upload size in bytes (default 2 MB) */
        'max_size'      => (int) _env_get($_env, 'UPLOAD_MAX_SIZE', '2097152'),
        /** Comma-separated list of allowed MIME types */
        'allowed_types' => array_map(
            'trim',
            explode(',', (string) _env_get($_env, 'UPLOAD_ALLOWED_TYPES', 'image/jpeg,image/png,image/webp'))
        ),
        /** Where uploaded files land (resolved at runtime) */
        'path'          => APP_STORAGE . DIRECTORY_SEPARATOR . 'uploads',
    ],

    // ── Logging ──────────────────────────────────────────────────────────────
    'log' => [
        /**
         * Supported levels (ascending verbosity):
         *   error | warning | info | debug
         */
        'level' => _env_get($_env, 'LOG_LEVEL', 'error'),
        'path'  => APP_LOGS . DIRECTORY_SEPARATOR . 'app.log',
    ],
];
