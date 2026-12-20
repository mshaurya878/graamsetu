<?php
/**
 * GraamSetu — Global Helper Functions
 *
 * Loaded once during bootstrap (via Composer autoload or a direct require).
 * Every function is guarded with function_exists() so this file can be
 * safely included multiple times without fatal redeclaration errors.
 *
 * Sections:
 *   1. Development utilities
 *   2. Environment & configuration
 *   3. Path & URL utilities
 *   4. HTTP utilities
 *   5. Authentication shortcuts
 *   6. CSRF protection
 *   7. Input / Output sanitisation
 *   8. String utilities
 *   9. Logging
 *  10. Pagination
 */

declare(strict_types=1);

// Ensure app constants are available (idempotent)
if (!defined('APP_ROOT')) {
    require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
}

// ============================================================================
// 1. Development utilities
// ============================================================================

if (!function_exists('dd')) {
    /**
     * Dump one or more variables and terminate execution.
     * Only intended for local development.
     *
     * @param mixed ...$vars
     * @return never
     */
    function dd(mixed ...$vars): never
    {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<pre style="background:#1e1e1e;color:#d4d4d4;padding:16px;font-size:13px;border-radius:4px;">';
        foreach ($vars as $var) {
            var_dump($var);
            echo PHP_EOL;
        }
        echo '</pre>';
        exit(0);
    }
}

// ============================================================================
// 2. Environment & configuration
// ============================================================================

if (!function_exists('env')) {
    /**
     * Retrieve an environment variable value set by the .env parser.
     *
     * @param string $key
     * @param mixed  $default Returned when the key is absent or empty string.
     * @return mixed
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);

        if ($value === false || $value === '') {
            return $default;
        }

        // Coerce common boolean strings
        return match (strtolower((string) $value)) {
            'true', '(true)'   => true,
            'false', '(false)' => false,
            'null', '(null)'   => null,
            default            => $value,
        };
    }
}

if (!function_exists('config')) {
    /**
     * Access configuration values using dot-notation.
     *
     * Example: config('db.host')  →  'localhost'
     *
     * @param string $key     Dot-separated path into the config array.
     * @param mixed  $default Returned when the path does not resolve.
     * @return mixed
     */
    function config(string $key, mixed $default = null): mixed
    {
        static $cfg = null;

        if ($cfg === null) {
            $cfg = require APP_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
        }

        $parts   = explode('.', $key);
        $current = $cfg;

        foreach ($parts as $part) {
            if (!is_array($current) || !array_key_exists($part, $current)) {
                return $default;
            }
            $current = $current[$part];
        }

        return $current;
    }
}

// ============================================================================
// 3. Path & URL utilities
// ============================================================================

if (!function_exists('base_path')) {
    /**
     * Return an absolute filesystem path rooted at the project root.
     *
     * @param string $path Optional sub-path (no leading slash needed).
     * @return string
     */
    function base_path(string $path = ''): string
    {
        return $path === ''
            ? APP_ROOT
            : APP_ROOT . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }
}

if (!function_exists('storage_path')) {
    /**
     * Return an absolute path inside storage/.
     *
     * @param string $path
     * @return string
     */
    function storage_path(string $path = ''): string
    {
        return $path === ''
            ? APP_STORAGE
            : APP_STORAGE . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }
}

if (!function_exists('view_path')) {
    /**
     * Return an absolute path inside app/Views/.
     *
     * @param string $path
     * @return string
     */
    function view_path(string $path = ''): string
    {
        return $path === ''
            ? APP_VIEWS
            : APP_VIEWS . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }
}

if (!function_exists('view')) {
    /**
     * Render a view template within an optional layout.
     *
     * @param string $template View name relative to views directory (e.g. 'home/index')
     * @param array $data Variables to extract for the view
     * @param string $layout Layout template under layouts/ (defaults to 'main', pass '' for no layout)
     */
    function view(string $template, array $data = [], string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);

        $viewFile = APP_VIEWS . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $template) . '.php';
        if (!file_exists($viewFile)) {
            http_response_code(500);
            log_error('Missing view template', ['template' => $template]);
            die('Internal Server Error: Unable to render requested page.');
        }

        ob_start();
        include $viewFile;
        $content = ob_get_clean();

        if ($layout !== '') {
            $layoutFile = APP_VIEWS . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . $layout . '.php';
            if (file_exists($layoutFile)) {
                include $layoutFile;
                return;
            }
        }

        echo $content;
    }
}

if (!function_exists('url')) {
    /**
     * Return an absolute public URL for the given path segment.
     *
     * @param string $path e.g. 'auth/login'
     * @return string
     */
    function url(string $path = ''): string
    {
        $configured = rtrim((string) config('app.url', 'http://localhost/graamsetu/public'), '/');
        if (strtolower($configured) === 'auto' && PHP_SAPI !== 'cli') {
            $protoHeader = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
            $isHttps     = ($protoHeader === 'https')
                || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
            $scheme      = $isHttps ? 'https' : 'http';
            $rawHost     = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $safeHost    = preg_match('/^[a-zA-Z0-9.\-:]+$/', $rawHost) ? $rawHost : 'localhost';
            $scriptDir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            $base        = $scheme . '://' . $safeHost . ($scriptDir !== '' && $scriptDir !== '.' ? $scriptDir : '');
        } else {
            $base = $configured;
        }

        $path = ltrim($path, '/');

        return $path === '' ? $base : $base . '/' . $path;
    }
}

// ============================================================================
// 4. HTTP utilities
// ============================================================================

if (!function_exists('redirect')) {
    /**
     * Issue an HTTP redirect and terminate the script.
     *
     * @param string $path  URL or path relative to public root.
     * @param int    $code  HTTP status code (301, 302, 303, 307…).
     * @return never
     */
    function redirect(string $path, int $code = 302): never
    {
        // If it does not look like an absolute URL, turn it into one
        $target = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
            ? $path
            : url($path);

        header('Location: ' . $target, true, $code);
        exit(0);
    }
}

// ============================================================================
// 5. Authentication shortcuts
// ============================================================================

if (!function_exists('is_logged_in')) {
    /**
     * Return true when a valid authenticated session exists.
     *
     * @return bool
     */
    function is_logged_in(): bool
    {
        // Session must already be started by Session::start() before calling this
        return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
    }
}

if (!function_exists('current_user_id')) {
    /**
     * Return the authenticated user's ID, or null when not logged in.
     *
     * @return int|null
     */
    function current_user_id(): ?int
    {
        return is_logged_in() ? (int) $_SESSION['user_id'] : null;
    }
}

if (!function_exists('current_user_role')) {
    /**
     * Return the authenticated user's role string, or null.
     *
     * @return string|null
     */
    function current_user_role(): ?string
    {
        return is_logged_in() ? (string) ($_SESSION['role'] ?? '') : null;
    }
}

if (!function_exists('has_role')) {
    /**
     * Return true when the current user has the specified role.
     * Always returns false when not logged in.
     *
     * Checks all known session representations to stay robust against
     * future session-key changes: $_SESSION['role'], $_SESSION['user_role'],
     * and any array stored under $_SESSION['roles'] / $_SESSION['user_roles'].
     *
     * @param string $role
     * @return bool
     */
    function has_role(string $role): bool
    {
        if (!is_logged_in()) {
            return false;
        }

        // Deny on conflicting scalar session role declarations
        $scalarRole     = isset($_SESSION['role']) ? (string) $_SESSION['role'] : null;
        $scalarUserRole = isset($_SESSION['user_role']) ? (string) $_SESSION['user_role'] : null;
        if ($scalarRole !== null && $scalarUserRole !== null && $scalarRole !== $scalarUserRole) {
            return false;
        }

        // Authoritative role array takes precedence if present
        if (isset($_SESSION['roles']) && is_array($_SESSION['roles'])) {
            $roles = $_SESSION['roles'];
            if (isset($_SESSION['user_roles']) && is_array($_SESSION['user_roles'])) {
                $roles = array_values(array_intersect($roles, $_SESSION['user_roles']));
            }
            if (!in_array($role, $roles, true)) {
                return false;
            }
            // If a scalar role is also populated for a privileged role check, require no conflict
            if ($role === 'admin' && (($scalarRole !== null && $scalarRole !== 'admin') || ($scalarUserRole !== null && $scalarUserRole !== 'admin'))) {
                return false;
            }
            return true;
        }

        $effectiveScalar = $scalarRole ?? $scalarUserRole;
        return $effectiveScalar === $role;
    }
}

// ============================================================================
// 6. CSRF protection
// ============================================================================

if (!function_exists('flash')) {
    /**
     * Store or retrieve a flash message.
     * Supports both:
     *   flash(string $key, ?string $message = null)
     *   flash(Session $session, string $key, ?string $message = null)
     *
     * @param mixed $arg1 Flash message key (string) OR Session object
     * @param string|null $arg2 Message text (string) OR Flash message key if $arg1 is Session
     * @param string|null $arg3 Message text if $arg1 is Session
     * @return string|null
     */
    function flash(mixed $arg1, ?string $arg2 = null, ?string $arg3 = null): ?string
    {
        if (is_object($arg1)) {
            $key = (string) $arg2;
            $message = $arg3;
        } else {
            $key = (string) $arg1;
            $message = $arg2;
        }

        if ($message !== null) {
            \App\Support\Session::flash($key, $message);
            return null;
        }
        return \App\Support\Session::getFlash($key);
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Return the current CSRF token, generating one if none exists.
     *
     * The token is stored in the session as $_SESSION['csrf_token'].
     *
     * @return string 64-character hex token
     */
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Return an HTML hidden input element carrying the CSRF token.
     * Drop this directly inside every <form> that mutates state.
     *
     * @return string
     */
    function csrf_field(): string
    {
        $token = escape(csrf_token());
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">'
             . '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}

if (!function_exists('verify_csrf')) {
    /**
     * Verify the CSRF token submitted with a POST request.
     *
     * Sends HTTP 403 and terminates if the token is absent or invalid.
     * Must be called after Session::start() and before processing any
     * state-changing form input.
     *
     * @param mixed $session Optional session or token parameter for compatibility
     * @param string|null $token Optional explicit token
     * @return void
     */
    function verify_csrf(mixed $session = null, ?string $token = null): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return; // Only enforce on state-changing requests
        }

        $submitted = $token;
        if ($submitted === null || $submitted === '') {
            $submitted = $_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }

        $expected = $_SESSION['csrf_token'] ?? '';

        // hash_equals() prevents timing side-channels
        if ($submitted === '' || $expected === '' || !hash_equals($expected, (string)$submitted)) {
            $reloadHref = url('login');
            $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
            $pathOnly = strtok($rawUri, '?') ?: '';
            $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
            $refParts = $ref !== '' ? @parse_url($ref) : false;
            $reqHost = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
            if (is_array($refParts) && !empty($refParts['path'])
                && str_starts_with((string) $refParts['path'], '/')
                && !str_starts_with((string) $refParts['path'], '//')
                && (empty($refParts['host']) || strtolower((string) $refParts['host']) === $reqHost)
            ) {
                $reloadHref = (string) $refParts['path'];
            } elseif (preg_match('#/(login|register|forgot-password)$#', $pathOnly)
                && str_starts_with($pathOnly, '/')
                && !str_starts_with($pathOnly, '//')
            ) {
                $reloadHref = $pathOnly;
            }

            http_response_code(403);
            echo '<h1>403 Forbidden</h1>'
               . '<p>Invalid or missing CSRF token. Your session may have expired or the form was submitted twice. '
               . '<a href="' . escape($reloadHref) . '">Reload the page</a> for a fresh token and try again.</p>';
            log_error('CSRF validation failed', [
                'ip'  => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'uri' => $_SERVER['REQUEST_URI'] ?? '',
            ]);
            exit(1);
        }

        // Rotate the token after a successful verification (double-submit defence)
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// ============================================================================
// 7. Input / Output sanitisation
// ============================================================================

if (!function_exists('sanitize_string')) {
    /**
     * Trim whitespace and strip HTML/PHP tags from a string.
     *
     * Use on plain-text inputs (names, descriptions, etc.).
     * Do NOT use on intentionally HTML-formatted content.
     *
     * @param string $s
     * @return string
     */
    function sanitize_string(string $s): string
    {
        return strip_tags(trim($s));
    }
}

if (!function_exists('escape')) {
    /**
     * HTML-encode a string for safe output inside HTML documents.
     *
     * Always use this when echoing user-supplied data into HTML.
     *
     * @param string $s
     * @return string
     */
    function escape(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

// ============================================================================
// 8. String utilities
// ============================================================================

if (!function_exists('generate_slug')) {
    /**
     * Convert a human-readable string to a URL-friendly slug.
     *
     * Example: "Hello World! 123" → "hello-world-123"
     *
     * @param string $text
     * @return string
     */
    function generate_slug(string $text): string
    {
        // Transliterate Unicode → ASCII where possible
        if (function_exists("transliterator_transliterate")) { $text = transliterator_transliterate("Any-Latin; Latin-ASCII", $text) ?: $text; }
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s\-]/', '', $text);    // strip non-alnum
        $text = preg_replace('/[\s\-]+/', '-', $text);           // collapse spaces/hyphens
        return trim($text, '-');
    }
}

if (!function_exists('generate_uuid')) {
    /**
     * Generate a version 4 (random) UUID.
     *
     * @return string e.g. "550e8400-e29b-41d4-a716-446655440000"
     */
    function generate_uuid(): string
    {
        $bytes = random_bytes(16);

        // Set version (4) and variant (RFC 4122) bits
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}

if (!function_exists('generate_reference_number')) {
    /**
     * Generate a human-readable, unique reference number.
     *
     * Format: GS-YYYY-XXXXXXXX  (GS = GraamSetu, YYYY = current year,
     *         XXXXXXXX = 8 random uppercase hexadecimal characters)
     *
     * Example: "GS-2025-3F7A12BC"
     *
     * @return string
     */
    function generate_reference_number(): string
    {
        $year   = date('Y');
        $random = strtoupper(bin2hex(random_bytes(4))); // 8 hex chars

        return "GS-{$year}-{$random}";
    }
}

// ============================================================================
// 9. Logging
// ============================================================================

/**
 * Internal: write a formatted log entry to the configured log file.
 *
 * @param string               $level   e.g. 'ERROR', 'INFO', 'DEBUG'
 * @param string               $message Human-readable message.
 * @param array<string, mixed> $context Optional associative context data.
 * @return void
 */
function _graamsetu_write_log(string $level, string $message, array $context = []): void
{
    $logPath = defined('APP_LOGS')
        ? APP_LOGS . DIRECTORY_SEPARATOR . 'app.log'
        : sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'graamsetu_app.log';

    // Ensure the log directory exists
    $logDir = dirname($logPath);
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    $timestamp = date('Y-m-d H:i:s');
    $contextStr = $context ? ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    $entry = "[{$timestamp}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

    @file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX);
}

if (!function_exists('log_error')) {
    /**
     * Write an ERROR-level entry to the application log.
     *
     * @param string               $message
     * @param array<string, mixed> $context
     * @return void
     */
    function log_error(string $message, array $context = []): void
    {
        _graamsetu_write_log('ERROR', $message, $context);
    }
}

if (!function_exists('log_info')) {
    /**
     * Write an INFO-level entry to the application log.
     *
     * @param string               $message
     * @param array<string, mixed> $context
     * @return void
     */
    function log_info(string $message, array $context = []): void
    {
        _graamsetu_write_log('INFO', $message, $context);
    }
}

// ============================================================================
// 10. Pagination
// ============================================================================

if (!function_exists('paginate')) {
    /**
     * Compute pagination metadata for a result set.
     *
     * Returns an array suitable for building page controls in a view:
     * [
     *   'total'        => int,   // total number of records
     *   'per_page'     => int,   // records per page
     *   'current_page' => int,   // 1-based current page
     *   'last_page'    => int,   // 1-based last page
     *   'from'         => int,   // 1-based index of first record on this page
     *   'to'           => int,   // 1-based index of last record on this page
     *   'offset'       => int,   // 0-based SQL OFFSET for the current page
     *   'has_previous' => bool,
     *   'has_next'     => bool,
     *   'previous_page'=> int,
     *   'next_page'    => int,
     * ]
     *
     * @param int $total       Total number of records in the full result set.
     * @param int $perPage     Desired records per page (minimum 1).
     * @param int $currentPage Current 1-based page number (clamped to valid range).
     * @return array<string, int|bool>
     */
    function paginate(int $total, int $perPage, int $currentPage): array
    {
        $perPage     = max(1, $perPage);
        $total       = max(0, $total);
        $lastPage    = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $currentPage = max(1, min($currentPage, $lastPage));

        $offset = ($currentPage - 1) * $perPage;
        $from   = $total > 0 ? $offset + 1 : 0;
        $to     = min($offset + $perPage, $total);

        return [
            'total'         => $total,
            'per_page'      => $perPage,
            'current_page'  => $currentPage,
            'last_page'     => $lastPage,
            'totalPages'    => $lastPage,
            'from'          => $from,
            'to'            => $to,
            'offset'        => $offset,
            'has_previous'  => $currentPage > 1,
            'has_next'      => $currentPage < $lastPage,
            'hasPrev'       => $currentPage > 1,
            'hasNext'       => $currentPage < $lastPage,
            'previous_page' => max(1, $currentPage - 1),
            'next_page'     => min($lastPage, $currentPage + 1),
        ];
    }
}

