# GraamSetu — Authentication & Access Control Architecture

## 1. Overview
The GraamSetu authentication and access control subsystem implements a zero-trust, server-enforced security model designed specifically for public community infrastructure. It provides progressive brute-force defense, case-insensitive identity lookup, bcrypt password derivation, timing-attack-resistant verification, and role-based access control (RBAC).

---

## 2. Identity & Credential Policy

### 2.1 Username Identifier Policy
- **Format**: Alphanumeric characters, underscores (`_`), and hyphens (`-`).
- **Length**: Minimum 3 characters, maximum 50 characters.
- **Uniqueness**: Enforced via a `UNIQUE` database constraint on `users.username`.
- **Case Handling**: Usernames are case-preserved in storage but queried case-insensitively during authentication to prevent account spoofing via homoglyphs or casing variations.
- **Email Alternative**: The login endpoint transparently accepts either username or verified email address.

### 2.2 Password Policy
- **Minimum Length**: 10 characters (server-enforced).
- **Complexity**: Must contain at least one uppercase letter, one lowercase letter, one digit, and one special character (`[^a-zA-Z0-9]`).
- **Storage**: Plaintext passwords are **never** logged, cached, transmitted unencrypted, or stored in any database, session, or documentation file.
- **Hashing**: Derived exclusively using PHP's native `password_hash()` with `PASSWORD_BCRYPT` and an algorithmic cost factor of 12.
- **Verification**: Verified using `password_verify()`. If an attempted username does not exist, a constant-time dummy verification is executed against a pre-computed hash to eliminate timing discrepancies and prevent username enumeration attacks.

---

## 3. Progressive Login Lockout Engine

### 3.1 Policy Specification
To protect rural users against automated credential stuffing and brute-force attacks while minimizing administrative intervention, GraamSetu uses an escalating, durable progressive lockout policy:

| Consecutive Failures | Lockout Duration | Escalation Stage |
|----------------------|------------------|-------------------|
| 1–2 failures         | No lockout       | Pre-lockout warning |
| 3 failures           | **5 minutes** (300 sec) | Lockout Level 1 |
| +3 failures (after L1 expires) | **1 hour** (3,600 sec) | Lockout Level 2 |
| +3 failures (after L2 expires) | **Progressive escalation** | Level $N$: $(N - 1) \times 1\text{ hour}$ |

### 3.2 Lockout Engine Rules
1. **Durable Persistence**: All login attempts are recorded in the `login_security_events` table with UTC timestamps (`created_at`) and IP hashes (`SHA-256`), ensuring lockouts persist reliably across web server restarts and session purges.
2. **Consecutive Counter Reset**: A successful authentication immediately writes a `login_success` event, resetting the consecutive failure counter to zero.
3. **Generic User-Facing Error Messages**: Unsuccessful login attempts always return a generic error message:  
   `"Invalid username or password."`  
   No feedback is ever provided that would reveal whether the username exists or which credential component was incorrect.
4. **Active Lockout Response**: When an account is actively locked, the system responds with:  
   `"Account is temporarily locked due to multiple failed login attempts."`  
   Subsequent login attempts during the lock window are rejected immediately without performing password verification, preventing CPU exhaustion.

---

## 4. Session Security Lifecycle

- **Session Handlers**: Governed by `App\Support\Session` with strict configuration:
  - `session.use_strict_mode = 1`
  - `session.use_only_cookies = 1`
  - `session.cookie_httponly = 1`
  - `session.cookie_samesite = 'Lax'` (or `'Strict'` for sensitive state transitions)
- **Session Fixation Defense**: Calls `session_regenerate_id(true)` upon every successful authentication and privilege escalation.
- **Idle Timeout**: Automatically invalidates sessions after **30 minutes (1,800 seconds)** of inactivity.
- **Absolute Session Lifetime**: Hard session termination after **2 hours (7,200 seconds)** regardless of activity.

---

## 5. Role-Based Access Control (RBAC)

The application defines three standard hierarchical roles in the `roles` table:

1. **`citizen`**: Registered community members. Authorized to submit complaints, view their own complaint history, update their personal profile, and view approved public services and announcements.
2. **`business_owner`**: Local entrepreneurs. Inherits citizen capabilities plus the ability to create, view, and update their own local business listings.
3. **`admin`**: System administrators. Authorized to manage users, roles, categories, services, announcements, moderate business listings, oversee complaints, inspect security events, and audit logs.

### 5.1 Route Access Enforcement Matrix
All route policies are evaluated on the server side prior to controller execution via `AuthMiddleware`:
- `requireAuth()`: Verifies valid active session.
- `requireRole($role)`: Verifies assigned role ID in database.
- `requireOwnership($ownerField, $resourceOwnerId)`: Verifies that the authenticated user owns the resource or holds administrator privileges.

---

## 6. First-Run Administrator Bootstrap

The system supports a deterministic, CLI-only bootstrap workflow implemented in `scripts/setup.php`:
- **Execution Constraint**: Restricted exclusively to CLI (`php_sapi_name() === 'cli'`). Any web request is immediately aborted.
- **Admin Identity**: Initialized for administrator **Shaurya Mishra** (`mishrashaurya556@gmail.com`, username `shaurya_mishra`).
- **Initial Password Generation**: Supports interactive manual input or cryptographically secure automatic generation (`--generate-password`).
- **One-Time Display**: If generated automatically, the generated password is shown strictly once to the CLI operator with an explicit instruction to change it upon first login.
- **Zero-Storage Policy**: The plaintext password is never written to disk, `.env`, configuration files, logs, or database columns. Only the bcrypt hash is committed to `users.password_hash`.
- **Idempotency Guard**: Once executed, `site_settings.setup_complete` is flagged as `'1'`. Re-running the script safely aborts to prevent unauthorized account overwrites.
