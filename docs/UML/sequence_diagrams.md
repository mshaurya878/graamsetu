# GraamSetu — Sequence Diagrams

## 1. Authentication & Session Initialization Sequence

```mermaid
sequenceDiagram
    autonumber
    actor User as Citizen / Administrator
    participant Browser
    participant Router as App Router
    participant AuthCtrl as AuthController
    participant AuthSvc as AuthService
    participant UserRepo as UserRepository
    participant DB as MariaDB (graamsetu_db)
    participant Sess as Session Manager

    User->>Browser: Enters credentials & clicks Login
    Browser->>Router: POST /login (with CSRF token)
    Router->>AuthCtrl: processLogin()
    AuthCtrl->>AuthCtrl: verify_csrf()
    AuthCtrl->>AuthSvc: login(username, password, session)
    AuthSvc->>DB: Query login_security_events for active lockout
    alt Account is actively locked
        AuthSvc-->>AuthCtrl: Locked error (with unlock time)
        AuthCtrl-->>Browser: Display temporary lock notice
    else Account is not locked
        AuthSvc->>UserRepo: findByUsername(username)
        UserRepo->>DB: SELECT * FROM users WHERE username = ?
        DB-->>UserRepo: Return user record (or null)
        UserRepo-->>AuthSvc: User data
        AuthSvc->>AuthSvc: password_verify(password, hash)
        alt Password valid & Account active
            AuthSvc->>DB: INSERT login_success INTO login_security_events
            AuthSvc->>UserRepo: updateLastLogin(user_id)
            AuthSvc->>Sess: regenerate() & set user session state
            AuthSvc-->>AuthCtrl: Success
            AuthCtrl-->>Browser: 302 Redirect to Dashboard
        else Password invalid or user missing
            AuthSvc->>DB: INSERT login_failure INTO login_security_events
            AuthSvc->>DB: Check if consecutive failures reach threshold (3, 6, ...)
            AuthSvc-->>AuthCtrl: Generic "Invalid username or password"
            AuthCtrl-->>Browser: Display generic error message
        end
    end
```

---

## 2. Citizen Grievance Submission Sequence

```mermaid
sequenceDiagram
    autonumber
    actor Citizen
    participant Browser
    participant Router as App Router
    participant CompCtrl as ComplaintController
    participant CompRepo as ComplaintRepository
    participant AuditRepo as AuditLogRepository
    participant DB as MariaDB

    Citizen->>Browser: Fills complaint form & clicks Submit
    Browser->>Router: POST /complaints/submit (CSRF, subject, description, type, priority)
    Router->>CompCtrl: processSubmit()
    CompCtrl->>CompCtrl: requireAuth() & verify_csrf()
    CompCtrl->>CompCtrl: Validate input fields
    CompCtrl->>CompRepo: generateReferenceNumber()
    CompRepo-->>CompCtrl: Return unique reference (e.g. GS-2026-A1B2C3D4)
    CompCtrl->>CompRepo: create(complaintData)
    CompRepo->>DB: INSERT INTO complaints (...) VALUES (...)
    DB-->>CompRepo: Return new complaint ID
    CompCtrl->>AuditRepo: logAction(user_id, 'complaint_created', complaint_id)
    CompCtrl-->>Browser: 302 Redirect to /complaints/track/GS-2026-A1B2C3D4
    Browser->>Router: GET /complaints/track/GS-2026-A1B2C3D4
    Router->>CompCtrl: track(reference)
    CompCtrl->>CompRepo: findByReference(reference)
    CompCtrl->>CompCtrl: Verify submitted_by === current_user_id() (IDOR check)
    CompCtrl->>CompRepo: getUpdates(complaint_id, includeInternal=false)
    CompRepo-->>CompCtrl: Return sanitized public timeline
    CompCtrl-->>Browser: Render tracking view with timeline
```

---

## 3. Administrative Business Listing Moderation Sequence

```mermaid
sequenceDiagram
    autonumber
    actor Admin
    participant Browser
    participant Router as App Router
    participant AdminCtrl as AdminController
    participant BizRepo as BusinessRepository
    participant AuditRepo as AuditLogRepository
    participant DB as MariaDB

    Admin->>Browser: Reviews pending business & clicks Approve
    Browser->>Router: POST /admin/businesses/{id}/approve (with CSRF)
    Router->>AdminCtrl: approveBusiness(id)
    AdminCtrl->>AdminCtrl: requireRole('admin') & verify_csrf()
    AdminCtrl->>BizRepo: updateModerationStatus(id, 'approved', admin_id, null)
    BizRepo->>DB: UPDATE businesses SET moderation_status='approved', reviewed_by=?, reviewed_at=NOW()
    DB-->>BizRepo: Success
    AdminCtrl->>AuditRepo: logAction(admin_id, 'business_approved', business_id)
    AuditRepo->>DB: INSERT INTO audit_logs (...)
    AdminCtrl-->>Browser: 302 Redirect to /admin/businesses with flash success
    Note over Browser,DB: The business is now immediately visible in public search and directory
```
