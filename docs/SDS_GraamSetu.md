# Software Design Specification (SDS) — GraamSetu

**Standard**: IEEE 1016-2009 (Systems and Software Engineering — Software Design Descriptions)  
**Project**: GraamSetu  
**Version**: 1.0.0  
**Status**: Baseline / Implemented  
**Date**: October 2026  
**Primary Architect**: Shaurya Mishra (`mishrashaurya556@gmail.com`)  

---

## 1. System Architecture & Layers

GraamSetu employs a decoupled, layered architectural pattern designed to enforce separation of concerns, testability, and strict defense-in-depth:

```
[ Browser / Client Interface ]
        │  (HTTPS / HTTP Requests with CSRF tokens)
        ▼
[ Apache Web Server (D:\xampp\apache) ]
        │  (Rewrite rule in public/.htaccess)
        ▼
[ Front Controller (public/index.php) ]
        │  (Bootstraps session, helpers, environment)
        ▼
[ Custom Router (app/Support/Router.php) ]
        │  (Regex matching, parameter capture)
        ▼
[ Security & Auth Middleware (app/Middleware/AuthMiddleware.php) ]
        │  (Authentication check, RBAC policy, CSRF validation)
        ▼
[ Application Controllers (app/Controllers/*) ]
        │  (Orchestrates business flow, handles input validation)
        ▼
[ Business Services Layer (app/Services/AuthService.php, etc.) ]
        │  (Core algorithmic rules, password policy, progressive lockout)
        ▼
[ Repository / Data-Access Layer (app/Repositories/*) ]
        │  (Explicit PDO prepared statements, transaction boundaries)
        ▼
[ MariaDB Database (127.0.0.1:3307 / graamsetu_db) ]
```

---

## 2. Directory Structure & Boundary Separation

```
graamsetu/
├── .env                       # Local environment secrets (Outside web root)
├── .env.example               # Sanitized template
├── .htaccess                  # Root protection (Require all denied for internal dirs)
├── app/
│   ├── Controllers/           # HTTP Request handling & view orchestration
│   ├── Middleware/            # AuthMiddleware & route gating
│   ├── Repositories/          # Data access via PDO (User, Complaint, Business, etc.)
│   ├── Services/              # Core business services (AuthService)
│   └── Support/               # Helpers, Session, Router, Auth utilities
├── config/
│   ├── app.php                # Environment parser & constants
│   └── database.php           # Singleton PDO connection factory
├── database/
│   ├── migrations/            # Versioned SQL migrations (001, 002)
│   └── schema.sql             # Consolidated master schema
├── docs/                      # Architectural, requirement, and UML specifications
│   └── UML/                   # Mermaid architectural diagrams
├── public/                    # Dedicated Apache DocumentRoot / Web Entrypoint
│   ├── .htaccess              # Security headers & index.php rewrite rules
│   ├── index.php              # Front controller
│   └── assets/
│       ├── css/               # Modular CSS design token system
│       └── js/                # Vanilla JavaScript modules
├── resources/
│   └── views/                 # View templates with layout nesting & component includes
├── scripts/
│   ├── setup.php              # Secure first-run CLI administrator bootstrap
│   ├── migrate.php            # CLI database migration runner
│   └── verify_environment.php # CLI system prerequisite inspector
├── storage/                   # Private application storage (logs, uploads)
└── tests/                     # Automated test suites (Unit, Security, Integration, Feature)
```

---

## 3. Database Design & Entity Relationships

The relational model is normalized to 3NF with strict referential integrity (`InnoDB`, `ON DELETE CASCADE` or `RESTRICT` as appropriate):

1. **`users`**: Central identity entity storing `public_id` (UUIDv4), `username`, `email`, `password_hash`, `status`, and security timestamps.
2. **`roles`**: Enumerated RBAC roles (`citizen`, `business_owner`, `admin`).
3. **`user_roles`**: Composite join table (`user_id`, `role_id`).
4. **`categories`**: Taxonomy domains with slug indexes and status toggles.
5. **`services`**: Local utility services associated with categories.
6. **`businesses`**: Commercial merchant listings linked to `owner_user_id` and `category_id`, featuring `moderation_status` (`pending`, `approved`, `rejected`, `suspended`).
7. **`announcements`**: Broadcast messages authored by administrators with publishing workflows.
8. **`complaints`**: Citizen grievances assigned a unique `reference_number` (`GS-YYYY-XXXXXXXX`).
9. **`complaint_updates`**: Granular progress updates storing dual message channels: `public_message` (citizen visible) and `internal_note` (admin restricted).
10. **`login_security_events`**: Immutable authentication telemetry driving progressive lockout calculations.
11. **`audit_logs`**: Tamper-evident record of administrative and security-critical system changes.
12. **`password_reset_tokens`**: Short-lived, cryptographically secure password reset tokens.
13. **`site_settings`**: Key-value system configuration store.

---

## 4. Key Algorithmic Designs

### 4.1 Progressive Lockout Algorithm (`AuthService::isAccountLocked`)
1. Query `login_security_events` for the latest event of type `login_success` or prior `account_locked` for the target username.
2. Count consecutive `login_failure` records occurring strictly after this checkpoint.
3. If failure count $< 3$: Account is unlocked.
4. If failure count $\ge 3$:
   - Calculate failure batch index: $k = \lfloor \text{failures} / 3 \rfloor$.
   - For $k = 1$: Lock duration is 300 seconds (5 minutes).
   - For $k = 2$: Lock duration is 3,600 seconds (1 hour).
   - For $k > 2$: Lock duration is $(k - 1) \times 3,600$ seconds.
   - Lock expiration timestamp: $T_{\text{expire}} = T_{\text{last\_failure}} + \text{Duration}$.
   - If current time $T_{\text{now}} < T_{\text{expire}}$: Account is actively locked until $T_{\text{expire}}$.

### 4.2 Timing Attack Neutralization (`AuthService::login`)
When an unrecognized username is supplied:
1. The system does not immediately return.
2. Instead, it executes `password_verify($password, $dummyHash)` against a pre-generated bcrypt hash.
3. This guarantees constant execution time regardless of username existence.
4. A generic error is returned: `"Invalid username or password."`

---

## 5. Security Architecture & Defense in Depth

| Threat Vector | Design Control | Implementation File |
|---------------|----------------|---------------------|
| SQL Injection | Parameterized PDO statements (`EMULATE_PREPARES=false`) | `app/Repositories/*` |
| Stored / Reflected XSS | Mandatory `escape()` on all view output variables | `app/Support/helpers.php`, `resources/views/*` |
| CSRF Exploits | Synchronizer token with `hash_equals()` validation | `app/Support/helpers.php` (`verify_csrf`) |
| Broken Object Access (IDOR) | Ownership check in controller before update/view | `ComplaintController`, `BusinessOwnerController` |
| Credential Stuffing | Progressive server-side lockout engine | `app/Services/AuthService.php` |
| Session Hijacking | HttpOnly, SameSite=Lax, strict mode, regeneration on login | `app/Support/Session.php` |
| Direct Secret Exposure | Deny-all `.htaccess` on storage, config, and database | Root `.htaccess`, `storage/*/.htaccess` |
