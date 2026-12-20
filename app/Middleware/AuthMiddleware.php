<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * AuthMiddleware
 *
 * Gate-keeper middleware executed before route handlers.
 * All checks are enforced server-side; client-side state is never trusted alone.
 *
 * Usage examples (in router / front-controller):
 *   $auth = new AuthMiddleware($session);
 *   $auth->requireAuth();
 *   $auth->requireRole('admin');
 */
class AuthMiddleware
{
    private \App\Support\Session $session;

    /** Path users are redirected to when unauthenticated. */
    private string $loginPath;

    /** Path shown (or redirected to) when authorisation fails. */
    private string $forbiddenPath;

    public function __construct(
        \App\Support\Session $session,
        string $loginPath     = '/login',
        string $forbiddenPath = '/403'
    ) {
        $this->session       = $session;
        $this->loginPath     = $loginPath;
        $this->forbiddenPath = $forbiddenPath;
    }

    // ------------------------------------------------------------------ //
    //  AUTHENTICATION GATE
    // ------------------------------------------------------------------ //

    /**
     * Abort with a redirect to login when no authenticated session exists.
     * Stores the originally requested URL so it can be restored after login.
     *
     * @return void  (terminates on redirect)
     */
    public function requireAuth(): void
    {
        if (!$this->isAuthenticated()) {
            // Remember where they were going so we can redirect after login
            $requestedUri = $_SERVER['REQUEST_URI'] ?? '/';
            $this->session->set('redirect_after_login', $requestedUri);

            $this->redirect($this->loginPath . '?reason=auth_required');
        }
    }

    // ------------------------------------------------------------------ //
    //  ROLE GATES
    // ------------------------------------------------------------------ //

    /**
     * Abort with 403 unless the current user holds exactly $role.
     *
     * @param string $role  Role name slug, e.g. 'admin', 'provider'.
     * @return void  (terminates on 403)
     */
    public function requireRole(string $role): void
    {
        $this->requireAuth(); // implicitly checks authentication first

        if (!$this->hasRole($role)) {
            $this->abort403();
        }
    }

    /**
     * Abort with 403 unless the current user holds at least one of $roles.
     *
     * @param string[] $roles
     * @return void
     */
    public function requireAnyRole(array $roles): void
    {
        $this->requireAuth();

        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return; // at least one matched – allow through
            }
        }

        $this->abort403();
    }

    // ------------------------------------------------------------------ //
    //  OWNERSHIP GATE
    // ------------------------------------------------------------------ //

    /**
     * Abort with 403 unless the current user is the resource owner OR is an admin.
     *
     * Admins always pass this check regardless of ownership, enabling moderation.
     *
     * @param string $ownerIdField      Session key that holds the owner's user ID
     *                                  (kept for interface compatibility; typically
     *                                   we compare against the session user ID).
     * @param int    $resourceOwnerId   The actual owner ID stored in the resource.
     * @return void
     */
    public function requireOwnership(string $ownerIdField, int $resourceOwnerId): void
    {
        $this->requireAuth();

        // Admins bypass ownership checks
        if ($this->hasRole('admin')) {
            return;
        }

        $currentUserId = (int) ($this->session->get('user_id') ?? 0);

        if ($currentUserId !== $resourceOwnerId) {
            $this->abort403();
        }
    }

    // ------------------------------------------------------------------ //
    //  CONVENIENCE HELPERS (public so controllers can call them too)
    // ------------------------------------------------------------------ //

    /**
     * Check whether a valid authenticated session is present.
     */
    public function isAuthenticated(): bool
    {
        return
            $this->session->has('user_id') &&
            $this->session->has('authenticated') &&
            $this->session->get('authenticated') === true;
    }

    /**
     * Check whether the current user's session includes a given role.
     *
     * Roles are stored as an array in $_SESSION['roles'].
     *
     * @param string $role
     * @return bool
     */
    public function hasRole(string $role): bool
    {
        $roles = $this->session->get('roles');

        if (!is_array($roles)) {
            return false;
        }

        return in_array($role, $roles, true);
    }

    // ------------------------------------------------------------------ //
    //  INTERNAL HELPERS
    // ------------------------------------------------------------------ //

    /**
     * Send a 403 Forbidden response.
     * Renders a minimal HTML page if no 403 view path is configured,
     * otherwise redirects to $this->forbiddenPath.
     */
    private function abort403(): never
    {
        http_response_code(403);

        // If project has a dedicated 403 view, include it; otherwise inline.
        $viewFile = dirname(__DIR__) . '/Views/errors/403.php';

        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
               . '<title>403 Forbidden – GraamSetu</title></head><body>'
               . '<h1>403 – Access Denied</h1>'
               . '<p>You do not have permission to access this resource.</p>'
               . '<a href="/">Return to home</a></body></html>';
        }

        exit;
    }

    /**
     * Perform an HTTP redirect and halt execution.
     *
     * @param string $url  Absolute path or full URL.
     */
    private function redirect(string $url): never
    {
        header('Location: ' . $url, true, 302);
        exit;
    }
}
