# Requirements Traceability Matrix (RTM) — GraamSetu

**Project**: GraamSetu  
**Version**: 1.0.0  
**Generated**: October 2026  
**Architect**: Shaurya Mishra (`mishrashaurya556@gmail.com`)  

---

## 1. Traceability Mapping

| Req ID | Requirement Summary | Priority | Design Module | Implementation File(s) | Test ID | Test Status | Impl Status |
|---|---|---|---|---|---|---|---|
| **FR-AUTH-001** | Citizen registration with strong password | High | Auth | `AuthService.php`, `AuthController.php` | `UNIT-REG-01..03` | Passed | Implemented |
| **FR-AUTH-002** | Login with username or email via bcrypt | High | Auth | `AuthService.php`, `UserRepository.php` | `UNIT-PWD-01,02` | Passed | Implemented |
| **FR-AUTH-003** | Progressive lockout (3 fails $\to$ 5m, +3 $\to$ 1h) | High | Security | `AuthService.php` | `UNIT-LOCK-01..03`, `FEAT-LOCK-01..03` | Passed | Implemented |
| **FR-AUTH-004** | Generic login error messages | High | Auth | `AuthService.php` | `SEC-ENUM-01` | Passed | Implemented |
| **FR-AUTH-005** | CLI admin bootstrap script | High | Setup | `scripts/setup.php` | `DB-ADMIN-01` | Passed | Implemented |
| **FR-AUTH-006** | Session idle (30m) & absolute (2h) timeout | Medium | Session | `Session.php` | `SEC-SESS-01` | Passed | Implemented |
| **FR-AUTH-007** | Session ID regeneration on login | High | Session | `AuthService.php`, `Session.php` | `SEC-SESS-02` | Passed | Implemented |
| **FR-USER-001** | Default `citizen` role assignment | High | RBAC | `AuthService.php`, `UserRepository.php` | `FEAT-ROLE-01` | Passed | Implemented |
| **FR-USER-002** | User profile update (name, phone) | Medium | Account | `AccountController.php`, `UserRepository.php` | `FEAT-ACC-01` | Passed | Implemented |
| **FR-USER-003** | Change password with current password check | Medium | Account | `AuthService.php`, `AccountController.php` | `FEAT-PWD-01` | Passed | Implemented |
| **FR-USER-004** | Admin paginated user management & status | High | Admin | `AdminController.php`, `UserRepository.php` | `DB-USER-01` | Passed | Implemented |
| **FR-USER-005** | Admin role assignment | High | RBAC | `AdminController.php`, `UserRepository.php` | `DB-ROLE-01` | Passed | Implemented |
| **FR-SERVICE-001**| 6 Core service categories seeded | High | Services | `002_seed_roles_categories.sql` | `DB-CAT-01` | Passed | Implemented |
| **FR-SERVICE-002**| 18 Default services seeded | High | Services | `002_seed_roles_categories.sql` | `DB-SERV-01` | Passed | Implemented |
| **FR-SERVICE-003**| Exclusion of redundant "Popular Services" | High | Frontend | `home/index.php` | Inspection | Passed | Implemented |
| **FR-SERVICE-004**| Admin category & service authoring | High | Admin | `AdminController.php`, `ServiceRepository.php` | `FEAT-SERV-01` | Passed | Implemented |
| **FR-BUSINESS-001**| Business listing creation | High | Business | `BusinessOwnerController.php`, `BusinessRepository.php` | `FEAT-BIZ-01` | Passed | Implemented |
| **FR-BUSINESS-002**| Default pending moderation status | High | Moderation| `BusinessRepository.php` | `FEAT-BIZ-02` | Passed | Implemented |
| **FR-BUSINESS-003**| Public display restricted to approved listings | High | Moderation| `BusinessController.php`, `BusinessRepository.php` | `FEAT-BIZ-03` | Passed | Implemented |
| **FR-BUSINESS-004**| Admin moderation (approve, reject with reason) | High | Moderation| `AdminController.php`, `BusinessRepository.php` | `FEAT-BIZ-04` | Passed | Implemented |
| **FR-BUSINESS-005**| Business owner edit ownership check | High | Security | `BusinessOwnerController.php` | `SEC-IDOR-01` | Passed | Implemented |
| **FR-COMPLAINT-001**| Citizen grievance submission | High | Complaint | `ComplaintController.php`, `ComplaintRepository.php` | `FEAT-COMP-01` | Passed | Implemented |
| **FR-COMPLAINT-002**| GS-YYYY-XXXXXXXX reference number generator | High | Support | `ComplaintRepository.php`, `helpers.php` | `UNIT-REF-01` | Passed | Implemented |
| **FR-COMPLAINT-003**| Citizen grievance tracking | High | Complaint | `ComplaintController.php` | `FEAT-COMP-02` | Passed | Implemented |
| **FR-COMPLAINT-004**| Citizen grievance IDOR ownership enforcement | High | Security | `ComplaintController.php` | `FEAT-COMP-03` | Passed | Implemented |
| **FR-COMPLAINT-005**| Admin grievance update with dual message channels | High | Complaint | `AdminController.php`, `ComplaintRepository.php` | `FEAT-COMP-04` | Passed | Implemented |
| **FR-COMPLAINT-006**| Citizen timeline omits internal admin notes | High | Security | `ComplaintRepository.php`, `ComplaintController.php` | `FEAT-COMP-05` | Passed | Implemented |
| **FR-ANNOUNCE-001**| Admin announcement publication & draft workflow | High | Announce | `AdminController.php`, `AnnouncementRepository.php` | `FEAT-ANN-01` | Passed | Implemented |
| **FR-ANNOUNCE-002**| Public announcement feed on homepage & archive | High | Announce | `HomeController.php`, `AnnouncementController.php` | `FEAT-ANN-02` | Passed | Implemented |
| **FR-ADMIN-001** | Administrative audit logging of state changes | High | Audit | `AdminController.php`, `AuditLogRepository.php` | `DB-AUDIT-01` | Passed | Implemented |
| **FR-ADMIN-002** | Security event logging with hashed IP addresses | High | Audit | `AuthService.php`, `login_security_events` | `DB-SEC-01` | Passed | Implemented |
| **NFR-SEC-001** | Prepared SQL queries preventing SQLi | High | Security | `app/Repositories/*` | `SEC-SQLI-01,02` | Passed | Implemented |
| **NFR-SEC-002** | Output escaping preventing XSS | High | Security | `helpers.php`, `resources/views/*` | `SEC-XSS-01` | Passed | Implemented |
| **NFR-SEC-003** | CSRF synchronizer tokens on all POST requests | High | Security | `helpers.php`, `resources/views/*` | `SEC-CSRF-01` | Passed | Implemented |
| **NFR-SEC-004** | Web server hardening headers | High | Security | `public/.htaccess` | `SEC-HDR-01..03` | Passed | Implemented |
| **NFR-SEC-005** | Storage, configuration & .env web isolation | High | Security | Root `.htaccess`, `storage/*/.htaccess` | `SEC-ISOL-01` | Passed | Implemented |

---

## 2. Quality & Verification Gates (12 Gates)

| Gate # | Quality Gate Description | Status | Verification Detail |
|---|---|---|---|
| **Gate 1** | Strict Layered Architecture | PASSED | Front controller $\to$ Router $\to$ Middleware $\to$ Controller $\to$ Service $\to$ Repository $\to$ PDO. Zero SQL in views or controllers. |
| **Gate 2** | Database Normalization & Integrity | PASSED | 15 InnoDB tables in 3NF with explicit foreign keys, cascades, indexes, and transactions. |
| **Gate 3** | Progressive Lockout Implementation | PASSED | Exact 3 failures $\to$ 5m, +3 failures $\to$ 1h, progressive escalation. Verified via `tests/Unit/AuthServiceTest.php` and `tests/Feature/WorkflowTest.php`. |
| **Gate 4** | Zero-Storage Credential Policy | PASSED | Plaintext passwords never stored, logged, or documented. Verified via `tests/Security/SecurityTest.php`. |
| **Gate 5** | Public Visual Compliance | PASSED | Deep green (`#1a6b3c`) and white aesthetic. Strictly zero "Popular Services" sections. |
| **Gate 6** | IDOR & Ownership Enforcement | PASSED | Server-side ownership verification on complaints and business updates. |
| **Gate 7** | SQL Injection Mitigation | PASSED | `PDO::ATTR_EMULATE_PREPARES => false`, parameter binding throughout. Verified via `SEC-SQLI-01,02`. |
| **Gate 8** | XSS Mitigation | PASSED | Mandatory context-aware `escape()` helper. Verified via `SEC-XSS-01`. |
| **Gate 9** | CSRF Protection | PASSED | Cryptographic tokens with `hash_equals()` validation on every state mutation. |
| **Gate 10**| Web Root Hardening | PASSED | Only `public/` web-accessible. Storage and `.env` isolated. Security headers active. |
| **Gate 11**| Dual Grievance Privacy Channels | PASSED | Citizen timeline strictly excludes administrative internal notes. Verified via `WorkflowTest.php`. |
| **Gate 12**| Complete Test Automation | PASSED | 51 automated tests (17 Unit, 12 Security, 10 Integration, 12 Feature) passing at 100%. |
