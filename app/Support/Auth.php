<?php
/**
 * GraamSetu — Authentication Helper
 *
 * Provides static convenience methods that encapsulate all role/auth checks.
 * Every check is server-side only — never trust client-supplied data.
 *
 * Typical usage in a controller or route guard:
 *
 *   Auth::requireAuth();                // Redirect to login if not signed in
 *   Auth::requireRole('admin');         // 403 if wrong role
 *   Auth::requireAnyRole(['admin', 'provider']); // 403 if none match
 *
 *   $id   = Auth::userId();
 *   $role = Auth::role();
 *   $ok   = Auth::hasRole('customer');
 */

declare(strict_types=1);

namespace App\Support;

/**
 * Class Auth
 *
 * @package GraamSetu\Support
 */
class Auth
{
    /**
     * URL path (relative to public root) for the login page.
     * Unauthenticated users are redirected here.
     */
    private const LOGIN_PATH = 'auth/login';

    // Private constructor — all methods are static; no instances allowed.
    private function __construct() {}

    // =========================================================================
    // State queries
    // =========================================================================

    /**
     * Return true when the current request is from an authenticated user.
     *
     * @return bool
     */
    public static function check(): bool
    {
        return Session::isLoggedIn();
    }

    /**
     * Return the authenticated user's ID, or null when not logged in.
     *
     * @return int|null
     */
    public static function userId(): ?int
    {
        return Session::userId();
    }

    /**
     * Return the authenticated user's username, or null when not logged in.
     *
     * @return string|null
     */
    public static function username(): ?string
    {
        return Session::username();
    }

    /**
     * Return the authenticated user's role string, or null when not logged in.
     *
     * @return string|null
     */
    public static function role(): ?string
    {
        return Session::role();
    }

    /**
     * Return true when the authenticated user has the given role.
     *
     * Always returns false when the user is not logged in.
     *
     * @param string $role e.g. 'admin', 'provider', 'customer'
     * @return bool
     */
    public static function hasRole(string $role): bool
    {
        return self::check() && self::role() === $role;
    }

    // =========================================================================
    // Access guards (terminate on failure)
    // =========================================================================

    /**
     * Require the user to be authenticated.
     *
     * If not logged in, stores the current URL as "intended" then
     * redirects to the login page. Script execution stops.
     *
     * @return void
     */
    public static function requireAuth(): void
    {
        if (self::check()) {
            return; // Authenticated — allow through
        }

        // Preserve the intended destination so login can redirect back
        $intendedUri = $_SERVER['REQUEST_URI'] ?? '';
        if ($intendedUri !== '') {
            Session::set('intended_url', $intendedUri);
        }

        // Flash a notice for the login page to display
        Session::flash('info', 'Please sign in to continue.');

        // Redirect to login (redirect() helper handles absolute URL resolution)
        if (function_exists('redirect')) {
            redirect(self::LOGIN_PATH);
        } else {
            // Fallback when helpers are not yet loaded
            $base   = rtrim((string) (function_exists('config') ? config('app.url', '') : ''), '/');
            $target = $base . '/' . self::LOGIN_PATH;
            header('Location: ' . $target, true, 302);
            exit(0);
        }
    }

    /**
     * Require the authenticated user to have a specific role.
     *
     * Calls requireAuth() first (so unauthenticated users go to login).
     * If authenticated but the role does not match, sends HTTP 403.
     *
     * @param string $role Required role string.
     * @return void
     */
    public static function requireRole(string $role): void
    {
        // Must be logged in first
        self::requireAuth();

        if (self::hasRole($role)) {
            return; // Correct role — allow through
        }

        self::sendForbidden(
            "You need the '{$role}' role to access this page."
        );
    }

    /**
     * Require the authenticated user to have at least one of the given roles.
     *
     * Calls requireAuth() first (so unauthenticated users go to login).
     * If authenticated but no role matches, sends HTTP 403.
     *
     * @param string[] $roles Array of acceptable role strings.
     * @return void
     */
    public static function requireAnyRole(array $roles): void
    {
        // Must be logged in first
        self::requireAuth();

        $currentRole = self::role();

        foreach ($roles as $role) {
            if ($currentRole === $role) {
                return; // One of the accepted roles matched — allow through
            }
        }

        $allowed = implode(', ', $roles);
        self::sendForbidden(
            "Access restricted. Required role(s): {$allowed}."
        );
    }

    // =========================================================================
    // Internal helpers
    // =========================================================================

    /**
     * Emit a 403 Forbidden response and terminate execution.
     *
     * @param string $reason Human-readable explanation (NOT shown verbatim
     *                       in production — logged server-side only).
     * @return never
     */
    private static function sendForbidden(string $reason): never
    {
        http_response_code(403);

        // Log the access violation
        if (function_exists('log_error')) {
            log_error('Access denied: ' . $reason, [
                'user_id' => self::userId(),
                'role'    => self::role(),
                'uri'     => $_SERVER['REQUEST_URI'] ?? '',
                'ip'      => $_SERVER['REMOTE_ADDR'] ?? '',
            ]);
        }

        // Render a minimal 403 page; a full themed error page can replace this
        $isDebug = function_exists('config') ? (bool) config('app.debug', false) : false;

        // Look for a custom 403 view
        $viewFile = defined('APP_VIEWS')
            ? APP_VIEWS . DIRECTORY_SEPARATOR . 'errors' . DIRECTORY_SEPARATOR . '403.php'
            : null;

        if ($viewFile !== null && is_file($viewFile)) {
            include $viewFile;
        } else {
            echo '<!DOCTYPE html><html lang="en"><head>'
                . '<meta charset="UTF-8"><title>403 Forbidden — GraamSetu</title>'
                . '<style>body{font-family:sans-serif;padding:2rem;color:#333}'
                . 'h1{color:#c0392b}</style></head><body>'
                . '<h1>403 — Access Denied</h1>'
                . '<p>You do not have permission to view this page.</p>';

            if ($isDebug) {
                echo '<p><em>' . htmlspecialchars($reason, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</em></p>';
            }

            echo '<p><a href="javascript:history.back()">Go Back</a></p>'
                . '</body></html>';
        }

        exit(1);
    }
}
