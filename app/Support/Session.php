<?php
/**
 * GraamSetu — Session Manager
 *
 * Wraps PHP's native session handling with security hardening:
 *   – strict mode (prevents session fixation)
 *   – HttpOnly cookies (blocks JS access)
 *   – SameSite=Lax (CSRF mitigation for cross-site requests)
 *   – Configurable HTTPS-only flag
 *   – Idle timeout + absolute lifetime enforcement
 *   – Flash message support (one-time notices across redirects)
 *
 * Usage:
 *   Session::start();           // call once, early in bootstrap
 *   Session::set('key', $val);
 *   $val = Session::get('key');
 *   Session::flash('success', 'Record saved.');
 *   $msg = Session::getFlash('success');
 */

declare(strict_types=1);

namespace App\Support;

/**
 * Class Session
 *
 * @package GraamSetu\Support
 */
class Session
{
    // ── Internal key names stored in $_SESSION ────────────────────────────
    private const KEY_USER_ID       = 'user_id';
    private const KEY_USERNAME      = 'username';
    private const KEY_ROLE          = 'role';
    private const KEY_CSRF          = 'csrf_token';
    private const KEY_LOGIN_TIME    = 'login_time';
    private const KEY_LAST_ACTIVITY = 'last_activity';
    private const FLASH_PREFIX      = '_flash_';

    /**
     * Whether Session::start() has already been called this request.
     */
    private static bool $started = false;

    // =========================================================================
    // Lifecycle
    // =========================================================================

    /**
     * Start the session with security-hardened settings.
     *
     * Safe to call multiple times — subsequent calls are no-ops.
     *
     * @return void
     */
    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        // ── Pull settings from config ─────────────────────────────────────
        // Guard: config() helper may not be available if helpers.php hasn't
        // been included yet; fall back to safe defaults.
        $lifetime  = function_exists('config') ? (int) config('session.lifetime',      7200) : 7200;
        $idle      = function_exists('config') ? (int) config('session.idle_timeout',  1800) : 1800;
        $secure    = function_exists('config') ? (bool) config('session.cookie_secure', false) : false;
        $sameSite  = function_exists('config') ? (string) config('session.cookie_samesite', 'Lax') : 'Lax';

        // ── PHP INI directives (must be set before session_start) ─────────

        // Prevent session fixation: PHP will refuse to accept externally
        // supplied session IDs that it has not itself issued.
        ini_set('session.use_strict_mode', '1');

        // Cookies only — never allow session IDs in the URL
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid',    '0');

        // HttpOnly: JavaScript cannot read the session cookie
        ini_set('session.cookie_httponly', '1');

        // SameSite attribute
        ini_set('session.cookie_samesite', $sameSite);

        // Secure: only transmit over HTTPS (set per environment config)
        ini_set('session.cookie_secure', $secure ? '1' : '0');

        // Absolute session cookie lifetime (0 = browser session cookie, but
        // we still enforce absolute lifetime internally via $_SESSION data)
        ini_set('session.cookie_lifetime', '0');

        // Garbage collector probability / divisor (1% per request)
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor',     '100');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        // Use stronger session ID entropy
        ini_set('session.sid_length',      '48');
        ini_set('session.sid_bits_per_character', '6');

        // ── Start the session ─────────────────────────────────────────────
        session_start();
        self::$started = true;

        // ── Enforce idle timeout ──────────────────────────────────────────
        if (self::has(self::KEY_LAST_ACTIVITY)) {
            $lastActivity = (int) self::get(self::KEY_LAST_ACTIVITY);
            if ((time() - $lastActivity) > $idle) {
                self::destroy();
                return;
            }
        }

        // ── Enforce absolute session lifetime ─────────────────────────────
        if (self::has(self::KEY_LOGIN_TIME)) {
            $loginTime = (int) self::get(self::KEY_LOGIN_TIME);
            if ((time() - $loginTime) > $lifetime) {
                self::destroy();
                return;
            }
        }

        // Refresh last-activity timestamp on every request
        self::set(self::KEY_LAST_ACTIVITY, time());
    }

    /**
     * Regenerate the session ID (call after privilege changes, e.g. login).
     *
     * Deletes the old session file to prevent fixation.
     *
     * @return void
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * Destroy the session entirely and clear the cookie.
     *
     * @return void
     */
    public static function destroy(): void
    {
        $_SESSION = [];

        // Expire the session cookie
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
        self::$started = false;
    }

    // =========================================================================
    // Basic get / set / has / remove
    // =========================================================================

    /**
     * Retrieve a session value by key.
     *
     * @param string $key
     * @param mixed  $default Returned when the key does not exist.
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Store a value in the session.
     *
     * @param string $key
     * @param mixed  $value
     * @return void
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Return true when a key exists and is not null.
     *
     * @param string $key
     * @return bool
     */
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Remove a key from the session.
     *
     * @param string $key
     * @return void
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Delete a key from the session (alias for remove).
     * Safely unsets only the specified key from the active session.
     *
     * @param string $key
     * @return void
     */
    public static function delete(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Instance delegation for object-oriented consumers.
     *
     * @param string $name
     * @param array  $arguments
     * @return mixed
     */
    public function __call(string $name, array $arguments): mixed
    {
        if (method_exists(self::class, $name)) {
            return forward_static_call_array([self::class, $name], $arguments);
        }
        return null;
    }

    // =========================================================================
    // Flash messages (survive exactly one redirect)
    // =========================================================================

    /**
     * Store a flash message that will be available on the next request only.
     *
     * Keys are namespaced with FLASH_PREFIX to avoid collisions.
     *
     * @param string $key     Logical name, e.g. 'success', 'error', 'info'.
     * @param string $message The message text.
     * @return void
     */
    public static function flash(string $key, string $message): void
    {
        $_SESSION[self::FLASH_PREFIX . $key] = $message;
    }

    /**
     * Retrieve (and remove) a flash message.
     *
     * Returns null when the key has no pending flash.
     *
     * @param string $key
     * @return string|null
     */
    public static function getFlash(string $key): ?string
    {
        $flashKey = self::FLASH_PREFIX . $key;

        if (!isset($_SESSION[$flashKey])) {
            return null;
        }

        $message = (string) $_SESSION[$flashKey];
        unset($_SESSION[$flashKey]);

        return $message;
    }

    // =========================================================================
    // Authentication convenience setters / getters
    // =========================================================================

    /**
     * Persist authentication data after a successful login.
     *
     * @param int    $userId
     * @param string $username
     * @param string $role
     * @return void
     */
    public static function login(int $userId, string $username, string $role): void
    {
        self::regenerate(); // Prevent session fixation

        self::set(self::KEY_USER_ID,       $userId);
        self::set(self::KEY_USERNAME,       $username);
        self::set(self::KEY_ROLE,           $role);
        self::set(self::KEY_LOGIN_TIME,     time());
        self::set(self::KEY_LAST_ACTIVITY,  time());

        // Initialise a fresh CSRF token on login
        self::set(self::KEY_CSRF, bin2hex(random_bytes(32)));
    }

    /**
     * Return true when the user has an active authenticated session.
     *
     * @return bool
     */
    public static function isLoggedIn(): bool
    {
        return self::has(self::KEY_USER_ID) && (int) self::get(self::KEY_USER_ID) > 0;
    }

    /**
     * Return the authenticated user's ID, or null.
     *
     * @return int|null
     */
    public static function userId(): ?int
    {
        return self::isLoggedIn() ? (int) self::get(self::KEY_USER_ID) : null;
    }

    /**
     * Return the authenticated user's username, or null.
     *
     * @return string|null
     */
    public static function username(): ?string
    {
        return self::isLoggedIn() ? (string) self::get(self::KEY_USERNAME) : null;
    }

    /**
     * Return the authenticated user's role, or null.
     *
     * @return string|null
     */
    public static function role(): ?string
    {
        return self::isLoggedIn() ? (string) self::get(self::KEY_ROLE) : null;
    }

    /**
     * Return (or generate) the current CSRF token.
     *
     * @return string
     */
    public static function csrfToken(): string
    {
        if (!self::has(self::KEY_CSRF)) {
            self::set(self::KEY_CSRF, bin2hex(random_bytes(32)));
        }

        return (string) self::get(self::KEY_CSRF);
    }
}
