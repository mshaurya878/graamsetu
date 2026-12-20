<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use App\Support\Session;

/**
 * AuthService
 *
 * Handles all authentication business logic:
 *   - Registration (validation + user creation + role assignment)
 *   - Login with durable progressive lockout policy (stored in DB)
 *   - Logout
 *   - Password change
 *   - Password reset (token generation / validation / completion)
 *
 * ── LOCKOUT POLICY ──────────────────────────────────────────────────────────
 *  Level 1 : First  3 consecutive failures → locked 5 minutes  (300 s)
 *  Level 2 : Next   3 consecutive failures → locked 1 hour     (3 600 s)
 *  Level N : Every subsequent 3 failures   → locked N hours    (N × 3 600 s)
 *
 *  "Consecutive failures" resets to zero on any successful login.
 *  The counter only advances *after* a lockout expires; a user who
 *  hammers while locked does not escalate their lock level.
 *  All timestamps are stored / compared in UTC.
 * ────────────────────────────────────────────────────────────────────────────
 *
 * DB tables used (besides those accessed via UserRepository):
 *   login_security_events  – event log driving the lockout engine
 *   password_reset_tokens  – short-lived tokens for forgot-password flow
 */
class AuthService
{
    // Failures that trigger a new lockout level
    private const FAILURES_PER_LEVEL = 3;

    // Lockout durations per level (seconds)
    private const LEVEL_1_DURATION = 300;    //  5 minutes
    private const LEVEL_2_DURATION = 3600;   //  1 hour
    // Level N (≥ 2) = N × 3600 seconds

    // Password-reset token lifetime
    private const RESET_TOKEN_TTL_MINUTES = 15;
    private const RESET_RATE_LIMIT_MAX    = 5;
    private const RESET_RATE_WINDOW_SECS  = 900; // 15 minutes

    private UserRepository $userRepo;
    private \PDO $db;
    public bool $lockoutEnabled = true;

    public function __construct(UserRepository $userRepo, \PDO $db)
    {
        $this->userRepo = $userRepo;
        $this->db       = $db;
    }

    // ====================================================================== //
    //  REGISTRATION
    // ====================================================================== //

    /**
     * Validate registration data, hash the password, create the user, and
     * assign the default 'citizen' role.
     *
     * @param array $data  Keys: username, email, password, confirm_password, full_name, phone (opt)
     * @return array{success: bool, errors: array, user_id: int|null}
     */
    public function register(array $data): array
    {
        $errors = $this->validateRegistrationData($data);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors, 'user_id' => null];
        }

        // Generate a v4-style UUID for the public_id
        $publicId = $this->generateUuid();

        // Hash the password with bcrypt (cost 12 is a good balance for 2024+)
        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        try {
            $userId = $this->userRepo->create([
                'public_id'     => $publicId,
                'username'      => trim($data['username']),
                'email'         => strtolower(trim($data['email'])),
                'password_hash' => $passwordHash,
                'full_name'     => trim($data['full_name']),
                'phone'         => isset($data['phone']) ? trim($data['phone']) : null,
                'status'        => 'pending', // Requires administrator approval before activation
            ]);
        } catch (\Exception $e) {
            // Could be a duplicate key violation (race condition) – surface generically
            return [
                'success'  => false,
                'errors'   => ['general' => 'Registration failed. Please try again.'],
                'user_id'  => null,
            ];
        }

        // Assign default role
        $citizenRoleId = $this->userRepo->getRoleIdByName('citizen');
        if ($citizenRoleId !== null) {
            $this->userRepo->assignRole($userId, $citizenRoleId, null);
        }

        return ['success' => true, 'errors' => [], 'user_id' => $userId];
    }

    // ====================================================================== //
    //  LOGIN
    // ====================================================================== //

    /**
     * Attempt to authenticate a user.
     *
     * Steps:
     *  1. Check current lockout state → reject immediately if still locked
     *  2. Look up the user (always by username, case-insensitive)
     *  3. Verify password
     *  4. Record the attempt (success or failure)
     *  5. On success: regenerate session, populate session, redirect data
     *
     * Error messages are always generic to prevent username enumeration.
     *
     * @param string  $username  Username (or email – we try both)
     * @param string  $password  Plaintext password.
     * @param Session $session   Application session wrapper.
     * @return array{success: bool, error: string, locked: bool, lock_until: string|null}
     */
    public function login(string $username, string $password, Session $session): array
    {
        $genericError = 'Invalid username or password.';

        // ── 1. Lockout pre-check ──────────────────────────────────────────
        $lockState = $this->isAccountLocked($username);
        if ($lockState['locked']) {
            $lockUntil = $lockState['until'] instanceof \DateTime
                ? $lockState['until']->format('Y-m-d H:i:s') . ' UTC'
                : null;

            return [
                'success'    => false,
                'error'      => 'Account is temporarily locked due to multiple failed login attempts.',
                'locked'     => true,
                'lock_until' => $lockUntil,
            ];
        }

        // ── 2. User lookup (username OR email) ───────────────────────────
        $user = $this->userRepo->findByUsername($username);
        if ($user === null) {
            // Also try by email so the form accepts either identifier
            $user = $this->userRepo->findByEmail($username);
        }

        // ── 3. Password verification ──────────────────────────────────────
        // We always run password_verify (even on a dummy hash) to prevent
        // timing attacks that would reveal whether the username exists.
        $dummyHash       = '$2y$12$invalidsaltinvalidhashxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx';
        $storedHash      = $user['password_hash'] ?? $dummyHash;
        $passwordCorrect = password_verify($password, $storedHash);

        // Additional guard: reject suspended, disabled, or unapproved pending accounts
        if ($user !== null && $passwordCorrect) {
            if ($user['status'] === 'pending') {
                $this->recordLoginAttempt($username, (int)$user['id'], false);
                return [
                    'success'    => false,
                    'error'      => 'Your registration is pending administrator approval. Please wait for an administrator to activate your account.',
                    'locked'     => false,
                    'lock_until' => null,
                ];
            }
            if (in_array($user['status'] ?? '', ['suspended', 'disabled'], true)) {
                $this->recordLoginAttempt($username, (int)$user['id'], false);
                return [
                    'success'    => false,
                    'error'      => 'Your account has been deactivated or suspended. Please contact the administrator.',
                    'locked'     => false,
                    'lock_until' => null,
                ];
            }
        }

        $accountOk = $user !== null
                  && $passwordCorrect
                  && ($user['status'] ?? '') === 'active';

        // ── 4. Record attempt ─────────────────────────────────────────────
        $this->recordLoginAttempt($username, $user['id'] ?? null, $accountOk);

        if (!$accountOk) {
            // Re-check lock state after recording so we can tell the user
            // they just tripped a lockout on this very attempt.
            $newLockState = $this->isAccountLocked($username);
            if ($newLockState['locked']) {
                $lockUntil = $newLockState['until'] instanceof \DateTime
                    ? $newLockState['until']->format('Y-m-d H:i:s') . ' UTC'
                    : null;
                return [
                    'success'    => false,
                    'error'      => 'Account is temporarily locked due to multiple failed login attempts.',
                    'locked'     => true,
                    'lock_until' => $lockUntil,
                ];
            }

            return [
                'success'    => false,
                'error'      => $genericError,
                'locked'     => false,
                'lock_until' => null,
            ];
        }

        // ── 5. Successful login ───────────────────────────────────────────
        // Regenerate session ID to prevent session fixation
        $session->regenerate();

        $roles = $this->userRepo->getUserRoles((int) $user['id']);
        $primaryRole = 'citizen';
        if (in_array('admin', $roles, true)) {
            $primaryRole = 'admin';
        } elseif (in_array('business_owner', $roles, true)) {
            $primaryRole = 'business_owner';
        }

        $session->set('user_id',       (int) $user['id']);
        $session->set('public_id',     $user['public_id']);
        $session->set('username',      $user['username']);
        $session->set('full_name',     $user['full_name']);
        $session->set('email',         $user['email']);
        $session->set('role',          $primaryRole);
        $session->set('user_role',     $primaryRole);
        $session->set('roles',         $roles);
        $session->set('user_roles',    $roles);
        $session->set('authenticated', true);
        $session->set('login_time',    time());

        // Rehash the password if the algorithm/cost factor has changed
        if (password_needs_rehash($storedHash, PASSWORD_BCRYPT, ['cost' => 12])) {
            $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $this->userRepo->updatePasswordHash((int) $user['id'], $newHash);
        }

        $this->userRepo->updateLastLogin((int) $user['id']);

        return [
            'success'    => true,
            'error'      => '',
            'locked'     => false,
            'lock_until' => null,
        ];
    }

    // ====================================================================== //
    //  LOGOUT
    // ====================================================================== //

    /**
     * Destroy the user session completely.
     *
     * @param Session $session
     * @return void
     */
    public function logout(Session $session): void
    {
        $session->destroy();
    }

    // ====================================================================== //
    //  LOCKOUT ENGINE
    // ====================================================================== //

    /**
     * Determine whether the given username is currently locked out.
     *
     * Algorithm:
     *  - Find the most recent 'lockout' event for the username.
     *  - If it exists and its expiry is in the future → locked.
     *
     * @param string $username
     * @return array{locked: bool, until: \DateTime|null, lock_level: int}
     */
    public function isAccountLocked(string $username): array
    {
        if (!$this->lockoutEnabled) {
            return ['locked' => false, 'until' => null, 'lock_level' => 0];
        }

        $stmt = $this->db->prepare(
            "SELECT lock_until, lock_level
             FROM login_security_events
             WHERE username    = :username
               AND event_type  = 'lockout'
               AND lock_until  > UTC_TIMESTAMP()
             ORDER BY created_at DESC
             LIMIT 1"
        );
        $stmt->execute([':username' => $username]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($row === false) {
            return ['locked' => false, 'until' => null, 'lock_level' => 0];
        }

        $until = new \DateTime($row['lock_until'], new \DateTimeZone('UTC'));

        return [
            'locked'     => true,
            'until'      => $until,
            'lock_level' => (int) $row['lock_level'],
        ];
    }

    /**
     * Write a login_security_events row.
     *
     * On failure, also evaluates whether a new lockout should be imposed.
     *
     * @param string   $username
     * @param int|null $userId   NULL when the user doesn't exist.
     * @param bool     $success
     * @return void
     */
    public function recordLoginAttempt(string $username, ?int $userId, bool $success): void
    {
        $ip        = $this->getClientIp();
        $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

        if ($success) {
            // Record success and clear consecutive failure streak
            $stmt = $this->db->prepare(
                "INSERT INTO login_security_events
                    (username, user_id, event_type, ip_address, user_agent, created_at)
                 VALUES
                    (:username, :user_id, 'login_success', :ip, :ua, UTC_TIMESTAMP())"
            );
            $stmt->execute([
                ':username' => $username,
                ':user_id'  => $userId,
                ':ip'       => $ip,
                ':ua'       => $userAgent,
            ]);
            return;
        }

        // Record the failure
        $stmt = $this->db->prepare(
            "INSERT INTO login_security_events
                (username, user_id, event_type, ip_address, user_agent, created_at)
             VALUES
                (:username, :user_id, 'login_failure', :ip, :ua, UTC_TIMESTAMP())"
        );
        $stmt->execute([
            ':username' => $username,
            ':user_id'  => $userId,
            ':ip'       => $ip,
            ':ua'       => $userAgent,
        ]);

        // Now decide if this failure crosses a lockout threshold (only when lockout is enabled)
        if (!$this->lockoutEnabled) {
            return;
        }

        $consecutiveFails = $this->getConsecutiveFailures($username);

        if ($consecutiveFails > 0 && ($consecutiveFails % self::FAILURES_PER_LEVEL) === 0) {
            // Determine which level we're entering
            $newLevel       = (int) ($consecutiveFails / self::FAILURES_PER_LEVEL);
            $durationSecs   = $this->getLockoutDuration($newLevel);
            $lockUntilStr   = gmdate('Y-m-d H:i:s', time() + $durationSecs);

            $lockStmt = $this->db->prepare(
                "INSERT INTO login_security_events
                    (username, user_id, event_type, ip_address, user_agent, lock_until, lock_level, created_at)
                 VALUES
                    (:username, :user_id, 'lockout', :ip, :ua, :lock_until, :lock_level, UTC_TIMESTAMP())"
            );
            $lockStmt->execute([
                ':username'   => $username,
                ':user_id'    => $userId,
                ':ip'         => $ip,
                ':ua'         => $userAgent,
                ':lock_until' => $lockUntilStr,
                ':lock_level' => $newLevel,
            ]);
        }
    }

    /**
     * Count consecutive login failures since:
     *   a) the last successful login, OR
     *   b) the most recent lockout expiry (whichever is more recent).
     *
     * Attempts made *while* a lockout is still active do not increment the
     * counter (they are recorded but not counted toward the next lockout).
     *
     * @param string $username
     * @return int
     */
    public function getConsecutiveFailures(string $username): int
    {
        // Find the timestamp of the last "reset point":
        //   - a successful login, OR
        //   - a lockout's lock_until expiry (so after a lockout expires, the counter
        //     starts fresh from zero for the next level)
        $resetStmt = $this->db->prepare(
            "SELECT MAX(reset_point) AS last_reset
             FROM (
                 SELECT created_at AS reset_point
                 FROM login_security_events
                 WHERE username = :u1 AND event_type = 'login_success'
                 UNION ALL
                 SELECT lock_until AS reset_point
                 FROM login_security_events
                 WHERE username = :u2 AND event_type = 'lockout'
             ) AS reset_points"
        );
        $resetStmt->execute([':u1' => $username, ':u2' => $username]);
        $lastReset = $resetStmt->fetchColumn(); // NULL if no prior success or lockout

        // Count login_failure rows after the reset point (exclusive)
        if ($lastReset !== null && $lastReset !== false) {
            $failStmt = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM login_security_events
                 WHERE username    = :username
                   AND event_type  = 'login_failure'
                   AND created_at  > :last_reset"
            );
            $failStmt->execute([':username' => $username, ':last_reset' => $lastReset]);
        } else {
            // No prior success or lockout – count all failures ever
            $failStmt = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM login_security_events
                 WHERE username   = :username
                   AND event_type = 'login_failure'"
            );
            $failStmt->execute([':username' => $username]);
        }

        return (int) $failStmt->fetchColumn();
    }

    /**
     * Return lockout duration in seconds for the given lock level.
     *
     * Level 1 → 300 seconds (5 min)
     * Level 2 → 3 600 seconds (1 hr)
     * Level N → N × 3 600 seconds
     *
     * @param int $lockLevel  1-based lockout level.
     * @return int  Duration in seconds.
     */
    public function getLockoutDuration(int $lockLevel): int
    {
        if ($lockLevel <= 1) {
            return self::LEVEL_1_DURATION;
        }
        return ($lockLevel - 1) * self::LEVEL_2_DURATION;
    }

    // ====================================================================== //
    //  PASSWORD CHANGE (authenticated user)
    // ====================================================================== //

    /**
     * Allow an authenticated user to change their own password.
     *
     * @param int    $userId          Current user ID.
     * @param string $currentPassword Plaintext current password.
     * @param string $newPassword     Plaintext new password.
     * @return array{success: bool, errors: array}
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        $errors = [];

        $user = $this->userRepo->findById($userId);
        if ($user === null) {
            return ['success' => false, 'errors' => ['general' => 'User not found.']];
        }

        if (!password_verify($currentPassword, $user['password_hash'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        }

        $pwErrors = $this->validatePassword($newPassword);
        if (!empty($pwErrors)) {
            $errors['new_password'] = $pwErrors[0];
        }

        if ($currentPassword === $newPassword) {
            $errors['new_password'] = 'New password must differ from the current password.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->userRepo->updatePasswordHash($userId, $newHash);

        return ['success' => true, 'errors' => []];
    }

    // ====================================================================== //
    //  PASSWORD RESET (unauthenticated forgot-password flow)
    // ====================================================================== //

    /**
     * Initiate a forgot-password flow for the supplied email.
     *
     * Always returns a success-shaped response to prevent email enumeration.
     * The plaintext token is returned so the caller can send it by email.
     *
     * @param string $email
     * @return array{success: bool, token: string|null, user_id: int|null}
     */
    public function initiatePasswordReset(string $email): array
    {
        $user = $this->userRepo->findByEmail($email);

        // If user doesn't exist we still return "success" to avoid enumeration,
        // but we don't generate a token.
        if ($user === null || $user['status'] !== 'active') {
            return ['success' => true, 'token' => null, 'user_id' => null];
        }

        // Remove any prior reset tokens for this user
        $this->db->prepare(
            "DELETE FROM password_reset_tokens WHERE user_id = :uid"
        )->execute([':uid' => $user['id']]);

        // Generate a cryptographically random token (32 bytes → 64 hex chars)
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash  = hash('sha256', $plainToken);   // store hash only, return plaintext for email delivery
        $expiresAt  = gmdate('Y-m-d H:i:s', time() + self::RESET_TOKEN_TTL_MINUTES * 60);

        $stmt = $this->db->prepare(
            "INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (:uid, :hash, :expires, UTC_TIMESTAMP())"
        );
        $stmt->execute([
            ':uid'     => $user['id'],
            ':hash'    => $tokenHash,
            ':expires' => $expiresAt,
        ]);

        return [
            'success' => true,
            'token'   => $plainToken,
            'user_id' => (int) $user['id'],
        ];
    }

    /**
     * Check whether password-reset requests from this IP or identifier exceed the rate limit.
     */
    public function isPasswordResetRateLimited(string $identifier): bool
    {
        $ip     = $this->getClientIp();
        $cutoff = gmdate('Y-m-d H:i:s', time() - self::RESET_RATE_WINDOW_SECS);

        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM login_security_events
             WHERE event_type = 'password_reset_request'
               AND created_at > :cutoff
               AND (ip_address = :ip OR username = :ident)"
        );
        $stmt->execute([
            ':cutoff' => $cutoff,
            ':ip'     => $ip,
            ':ident'  => substr(strtolower(trim($identifier)), 0, 60),
        ]);

        return ((int) $stmt->fetchColumn()) >= self::RESET_RATE_LIMIT_MAX;
    }

    /**
     * Record a password-reset attempt for rate limiting and audit visibility (never stores tokens).
     */
    public function recordPasswordResetAttempt(string $identifier, ?int $userId = null): void
    {
        $ip        = $this->getClientIp();
        $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

        $stmt = $this->db->prepare(
            "INSERT INTO login_security_events
                (username, user_id, event_type, ip_address, user_agent, created_at)
             VALUES
                (:username, :user_id, 'password_reset_request', :ip, :ua, UTC_TIMESTAMP())"
        );
        $stmt->execute([
            ':username' => substr(strtolower(trim($identifier)), 0, 60),
            ':user_id'  => $userId,
            ':ip'       => $ip,
            ':ua'       => $userAgent,
        ]);
    }

    /**
     * Validate a password-reset token.
     *
     * @param string $token  Plaintext token from the reset link.
     * @return array|null    User row if valid and not expired; null otherwise.
     */
    public function validateResetToken(string $token): ?array
    {
        $tokenHash = hash('sha256', $token);

        $stmt = $this->db->prepare(
            "SELECT prt.user_id, prt.expires_at
             FROM password_reset_tokens prt
             WHERE prt.token_hash = :hash
               AND (prt.used = 0 OR prt.used IS NULL)
               AND prt.used_at IS NULL
               AND prt.expires_at > UTC_TIMESTAMP()
             LIMIT 1"
        );
        $stmt->execute([':hash' => $tokenHash]);
        $tokenRow = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($tokenRow === false) {
            return null;
        }

        return $this->userRepo->findById((int) $tokenRow['user_id']);
    }

    /**
     * Complete the password-reset flow: validate token, update hash, delete used token.
     *
     * @param string $token       Plaintext token from the reset link.
     * @param string $newPassword Plaintext new password.
     * @return array{success: bool, errors: array}
     */
    public function completePasswordReset(string $token, string $newPassword): array
    {
        $errors = [];

        $pwErrors = $this->validatePassword($newPassword);
        if (!empty($pwErrors)) {
            $errors['password'] = $pwErrors[0];
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $user = $this->validateResetToken($token);
        if ($user === null) {
            return [
                'success' => false,
                'errors'  => ['token' => 'Reset link is invalid or has expired. Please request a new one.'],
            ];
        }

        $tokenHash = hash('sha256', $token);
        $newHash   = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        // Update password
        $this->userRepo->updatePasswordHash((int) $user['id'], $newHash);

        // Delete used reset token(s) immediately after successful reset
        $this->db->prepare(
            "DELETE FROM password_reset_tokens WHERE token_hash = :hash OR user_id = :uid"
        )->execute([':hash' => $tokenHash, ':uid' => (int) $user['id']]);

        return ['success' => true, 'errors' => []];
    }

    // ====================================================================== //
    //  VALIDATION
    // ====================================================================== //

    /**
     * Validate all fields submitted during registration.
     *
     * Rules:
     *   username   : 3–50 chars, alphanumeric / underscore / hyphen, must be unique
     *   email      : valid format, must be unique
     *   password   : min 10 chars (see validatePassword for full ruleset)
     *   full_name  : 2–120 chars
     *   phone      : optional, digits + optional leading +, 7–15 chars
     *
     * @param array $data
     * @return array  Associative errors array (field → message). Empty = valid.
     */
    public function validateRegistrationData(array $data): array
    {
        $errors = [];

        // ── username ──────────────────────────────────────────────────────
        $username = trim($data['username'] ?? '');
        if ($username === '') {
            $errors['username'] = 'Username is required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors['username'] = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_\-]+$/', $username)) {
            $errors['username'] = 'Username may only contain letters, numbers, underscores and hyphens.';
        } elseif ($this->userRepo->findByUsername($username) !== null) {
            $errors['username'] = 'That username is already taken.';
        }

        // ── email ─────────────────────────────────────────────────────────
        $email = strtolower(trim($data['email'] ?? ''));
        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($this->userRepo->findByEmail($email) !== null) {
            $errors['email'] = 'An account with that email address already exists.';
        }

        // ── password ──────────────────────────────────────────────────────
        $pwErrors = $this->validatePassword($data['password'] ?? '');
        if (!empty($pwErrors)) {
            $errors['password'] = $pwErrors[0];
        }

        // ── confirm password ──────────────────────────────────────────────
        $confirmPassword = $data['confirm_password'] ?? $data['password_confirmation'] ?? '';
        if (($data['password'] ?? '') !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        // ── full_name ─────────────────────────────────────────────────────
        $fullName = trim($data['full_name'] ?? '');
        if ($fullName === '') {
            $errors['full_name'] = 'Full name is required.';
        } elseif (strlen($fullName) < 2) {
            $errors['full_name'] = 'Full name must be at least 2 characters.';
        } elseif (strlen($fullName) > 120) {
            $errors['full_name'] = 'Full name must not exceed 120 characters.';
        }

        // ── phone (optional) ──────────────────────────────────────────────
        $phone = trim($data['phone'] ?? '');
        if ($phone !== '') {
            if (!preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
                $errors['phone'] = 'Please enter a valid phone number (7–15 digits, optional leading +).';
            }
        }

        return $errors;
    }

    // ====================================================================== //
    //  PRIVATE HELPERS
    // ====================================================================== //

    /**
     * Validate a plaintext password against strength rules.
     *
     * @param string $password
     * @return string[]  List of violation messages. Empty = valid.
     */
    private function validatePassword(string $password): array
    {
        $errors = [];

        if (strlen($password) < 10) {
            $errors[] = 'Password must be at least 10 characters long.';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter.';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number.';
        }
        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            $errors[] = 'Password must contain at least one special character.';
        }

        return $errors;
    }

    /**
     * Generate a random UUID v4.
     *
     * @return string  e.g. '550e8400-e29b-41d4-a716-446655440000'
     */
    private function generateUuid(): string
    {
        $data    = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40); // version 4
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80); // variant RFC 4122

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Resolve the real client IP, honouring common reverse-proxy headers.
     * Falls back to REMOTE_ADDR.
     *
     * @return string
     */
    private function getClientIp(): string
    {
        $remote = $_SERVER['REMOTE_ADDR'] ?? '';
        return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
    }
}
