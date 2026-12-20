<?php

declare(strict_types=1);

/**
 * AuthController
 *
 * Handles all HTTP routes related to user authentication:
 *   GET/POST  /login
 *   GET/POST  /register
 *   GET       /logout
 *   GET/POST  /forgot-password
 *   GET/POST  /reset-password/{token}
 *
 * Conventions used throughout:
 *  - verify_csrf()    : helper that checks $_POST['csrf_token'] against session value;
 *                       aborts with 403 on mismatch (defined in helpers.php or bootstrap).
 *  - view()           : helper that include()s the right template from app/Views/.
 *  - redirect()       : helper wrapping header('Location: …') + exit.
 *  - flash()          : helper that stores one-time messages in the session.
 *  - csrf_token()     : helper that returns (and lazily creates) the CSRF token.
 *
 * No direct output is produced here; all presentation is delegated to views.
 */

namespace App\Controllers;

use App\Services\AuthService;
use App\Repositories\UserRepository;
use App\Support\Session;

class AuthController
{
    private AuthService    $authService;
    private UserRepository $userRepo;
    private Session        $session;

    public function __construct(?AuthService $authService = null, ?Session $session = null)
    {
        require_once APP_ROOT . '/config/database.php';
        $db = \Database::getConnection();
        $this->userRepo    = new UserRepository($db);
        $this->authService = $authService ?? new AuthService($this->userRepo, $db);
        $this->session     = $session ?? new Session();
    }

    // ====================================================================== //
    //  LOGIN
    // ====================================================================== //

    /**
     * GET /login
     * Render the login form. If already authenticated, redirect to dashboard.
     */
    public function showLogin(): void
    {
        if ($this->session->get('authenticated') === true) {
            redirect($this->dashboardPathForCurrentUser());
        }

        view('auth/login', [
            'csrf_token' => csrf_token($this->session),
            'old'        => [],
            'error'      => null,
            'locked'     => false,
            'lock_until' => null,
        ]);
    }

    /**
     * POST /login
     * Process login form submission with full lockout enforcement.
     */
    public function processLogin(): void
    {
        // ── CSRF guard ───────────────────────────────────────────────────
        verify_csrf();

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // ── Basic presence validation (keeps noise out of AuthService) ───
        if ($username === '' || $password === '') {
            view('auth/login', [
                'csrf_token' => csrf_token($this->session),
                'old'        => ['username' => htmlspecialchars($username, ENT_QUOTES, 'UTF-8')],
                'error'      => 'Please enter your username and password.',
                'locked'     => false,
                'lock_until' => null,
            ]);
            return;
        }

        // ── Delegate to AuthService ──────────────────────────────────────
        $result = $this->authService->login($username, $password, $this->session);

        if (!$result['success']) {
            view('auth/login', [
                'csrf_token' => csrf_token($this->session),
                'old'        => ['username' => htmlspecialchars($username, ENT_QUOTES, 'UTF-8')],
                'error'      => htmlspecialchars($result['error'], ENT_QUOTES, 'UTF-8'),
                'locked'     => $result['locked'],
                'lock_until' => $result['lock_until']
                                    ? htmlspecialchars($result['lock_until'], ENT_QUOTES, 'UTF-8')
                                    : null,
            ]);
            return;
        }

        // ── Success: go to intended destination or role-based dashboard ──
        $intendedUrl = $this->session->get('redirect_after_login');
        $this->session->delete('redirect_after_login');

        flash('success', 'Welcome back, ' . htmlspecialchars($this->session->get('full_name') ?? $username, ENT_QUOTES, 'UTF-8') . '!');

        redirect($intendedUrl ?: $this->dashboardPathForCurrentUser());
    }

    // ====================================================================== //
    //  REGISTRATION
    // ====================================================================== //

    /**
     * GET /register
     * Render the registration form.
     */
    public function showRegister(): void
    {
        if ($this->session->get('authenticated') === true) {
            redirect($this->dashboardPathForCurrentUser());
        }

        view('auth/register', [
            'csrf_token' => csrf_token($this->session),
            'old'        => [],
            'errors'     => [],
        ]);
    }

    /**
     * POST /register
     * Validate input and create a new citizen account.
     */
    public function processRegister(): void
    {
        // ── CSRF guard ───────────────────────────────────────────────────
        verify_csrf();

        $data = [
            'username'         => trim($_POST['username']         ?? ''),
            'email'            => trim($_POST['email']            ?? ''),
            'password'         => $_POST['password']              ?? '',
            'confirm_password' => $_POST['confirm_password']      ?? '',
            'full_name'        => trim($_POST['full_name']        ?? ''),
            'phone'            => trim($_POST['phone']            ?? ''),
        ];

        $result = $this->authService->register($data);

        if (!$result['success']) {
            // Re-populate form with safe old values (never echo raw POST)
            $old = [
                'username'  => htmlspecialchars($data['username'],  ENT_QUOTES, 'UTF-8'),
                'email'     => htmlspecialchars($data['email'],     ENT_QUOTES, 'UTF-8'),
                'full_name' => htmlspecialchars($data['full_name'], ENT_QUOTES, 'UTF-8'),
                'phone'     => htmlspecialchars($data['phone'],     ENT_QUOTES, 'UTF-8'),
            ];

            view('auth/register', [
                'csrf_token' => csrf_token($this->session),
                'old'        => $old,
                'errors'     => $result['errors'],
            ]);
            return;
        }

        flash('success', 'Registration submitted successfully! Your account is pending administrator approval. An admin will review and activate your account.');
        redirect('/login');
    }

    // ====================================================================== //
    //  LOGOUT
    // ====================================================================== //

    /**
     * GET /logout
     * Destroy the session and redirect to home.
     *
     * We also accept POST for CSRF-protected logout links, but a plain GET
     * redirect from the nav is acceptable for this UX (CSRF risk is low
     * for logout; the session cookie is already HttpOnly/SameSite=Lax).
     */
    public function logout(): void
    {
        // Optional: honour POST with CSRF token if your nav uses a form
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
        }

        $this->authService->logout($this->session);

        flash('info', 'You have been logged out.');
        redirect('/login');
    }

    // ====================================================================== //
    //  FORGOT PASSWORD
    // ====================================================================== //

    /**
     * GET /forgot-password
     * Render the forgot-password email form.
     */
    public function showForgotPassword(): void
    {
        view('auth/forgot_password', [
            'csrf_token' => csrf_token($this->session),
            'old'        => [],
            'errors'     => [],
            'sent'       => false,
        ]);
    }

    /**
     * POST /forgot-password
     * Accept email or username, enforce rate limit, generate 15-min reset token,
     * and deliver via SMTP mailer without exposing token or account existence.
     */
    public function processForgotPassword(): void
    {
        // ── CSRF guard ───────────────────────────────────────────────────
        verify_csrf();

        $input = trim($_POST['email'] ?? '');

        if ($input === '') {
            view('auth/forgot_password', [
                'csrf_token' => csrf_token($this->session),
                'old'        => ['email' => ''],
                'error'      => 'Please enter your registered email address or username.',
                'sent'       => false,
            ]);
            return;
        }

        // ── Rate-limit guard ─────────────────────────────────────────────
        if ($this->authService->isPasswordResetRateLimited($input)) {
            http_response_code(429);
            view('auth/forgot_password', [
                'csrf_token' => csrf_token($this->session),
                'old'        => ['email' => htmlspecialchars($input, ENT_QUOTES, 'UTF-8')],
                'error'      => 'Too many password reset requests. Please wait 15 minutes before trying again.',
                'sent'       => false,
            ]);
            return;
        }

        // Support lookup by either email address or username
        $user = filter_var($input, FILTER_VALIDATE_EMAIL)
            ? $this->userRepo->findByEmail(strtolower($input))
            : $this->userRepo->findByUsername($input);

        $this->authService->recordPasswordResetAttempt($input, $user ? (int) $user['id'] : null);

        if ($user !== null && ($user['status'] ?? '') === 'active') {
            $result = $this->authService->initiatePasswordReset($user['email']);
            if (!empty($result['token'])) {
                $resetUrl = url('reset-password/' . urlencode($result['token']));
                $mailer   = new \App\Services\MailService();
                $mailRes  = $mailer->sendPasswordResetEmail(
                    (string) $user['email'],
                    (string) ($user['full_name'] ?? ''),
                    $resetUrl,
                    15
                );
                if (!$mailRes['sent']) {
                    log_info('Password reset email not dispatched', [
                        'user_id' => (int) $user['id'],
                        'reason'  => $mailRes['reason'],
                    ]);
                }
            }
        }

        // Always render the identical neutral response regardless of account existence
        view('auth/forgot_password', [
            'csrf_token' => csrf_token($this->session),
            'old'        => ['email' => ''],
            'error'      => null,
            'sent'       => true,
        ]);
    }

    // ====================================================================== //
    //  PASSWORD RESET
    // ====================================================================== //

    /**
     * GET /reset-password/{token}
     * Render the new-password form after validating the token.
     *
     * @param string $token  Plaintext reset token from the URL.
     */
    public function showResetPassword(string $token): void
    {
        // Validate the token before showing the form
        $user = $this->authService->validateResetToken($token);

        if ($user === null) {
            flash('error', 'This password reset link is invalid or has expired. Please request a new one.');
            redirect('/forgot-password');
        }

        view('auth/reset_password', [
            'csrf_token' => csrf_token($this->session),
            'token'      => htmlspecialchars($token, ENT_QUOTES, 'UTF-8'),
            'errors'     => [],
        ]);
    }

    /**
     * POST /reset-password
     * Apply the new password if token is still valid.
     */
    public function processResetPassword(): void
    {
        // ── CSRF guard ───────────────────────────────────────────────────
        verify_csrf();

        $token           = $_POST['token']            ?? '';
        $newPassword     = $_POST['password']         ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Client-friendly mismatch check before calling service
        if ($newPassword !== $confirmPassword) {
            $user = $this->authService->validateResetToken($token);
            if ($user === null) {
                flash('error', 'Reset link is invalid or has expired.');
                redirect('/forgot-password');
            }

            view('auth/reset_password', [
                'csrf_token' => csrf_token($this->session),
                'token'      => htmlspecialchars($token, ENT_QUOTES, 'UTF-8'),
                'errors'     => ['confirm_password' => 'Passwords do not match.'],
            ]);
            return;
        }

        $result = $this->authService->completePasswordReset($token, $newPassword);

        if (!$result['success']) {
            // Token may have expired during form submission
            if (isset($result['errors']['token'])) {
                flash('error', $result['errors']['token']);
                redirect('/forgot-password');
                return;
            }

            // Validate the token once more to re-render the form
            $user = $this->authService->validateResetToken($token);
            if ($user === null) {
                flash('error', 'Reset link is invalid or has expired.');
                redirect('/forgot-password');
                return;
            }

            view('auth/reset_password', [
                'csrf_token' => csrf_token($this->session),
                'token'      => htmlspecialchars($token, ENT_QUOTES, 'UTF-8'),
                'errors'     => $result['errors'],
            ]);
            return;
        }

        flash('success', 'Your password has been reset. Please log in with your new password.');
        redirect('/login');
    }

    // ====================================================================== //
    //  PRIVATE HELPERS
    // ====================================================================== //

    /**
     * Determine the appropriate dashboard URL based on the current user's roles.
     *
     * @return string  Absolute path, e.g. '/admin/dashboard'
     */
    private function dashboardPathForCurrentUser(): string
    {
        $roles = $this->session->get('roles') ?? [];

        if (in_array('admin', $roles, true)) {
            return '/admin/dashboard';
        }
        if (in_array('provider', $roles, true)) {
            return '/provider/dashboard';
        }
        return '/dashboard'; // citizen / default
    }

    /**
     * Return the application base URL (scheme + host), with no trailing slash.
     * Used only for generating absolute reset URLs in emails / logs.
     *
     * @return string  e.g. 'http://localhost'
     */
    private function baseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host;
    }
}
