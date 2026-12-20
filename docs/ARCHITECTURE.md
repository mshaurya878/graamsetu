# GraamSetu — Technical Architecture Document

## 1. Architectural Philosophy
GraamSetu is designed under the principles of **Maintainability, Simplicity, and Defense-in-Depth**. Built for rural public service administration, it avoids heavy, complex runtime frameworks or cloud-vendor locks, prioritizing clean PHP 8 standard libraries, robust relational data constraints, and lightweight client assets.

---

## 2. Layered Architecture Pattern

```
1. Presentation Layer (Browser)
   └── Semantic HTML5 + Token-based CSS + Modular Vanilla JS
2. Web Transport Layer (Apache 2.4)
   └── Port 80, mod_rewrite, Hardened HTTP Headers
3. Routing & Gateway Layer
   └── Front Controller (public/index.php) + Custom Regex Router (Router.php)
4. Policy & Middleware Layer
   └── AuthMiddleware (Authentication, Role Verification, CSRF Check)
5. Presentation Controller Layer
   └── Application Controllers (app/Controllers/*)
6. Business Domain Layer
   └── Domain Services (AuthService, Session Manager)
7. Persistence Abstraction Layer
   └── Data Repositories using PDO with Prepared Statements (app/Repositories/*)
8. Relational Storage Layer
   └── MariaDB 10.4 InnoDB Database (graamsetu_db on port 3307)
```

---

## 3. Directory Isolation & Web Root Security
A core requirement is that non-public application code must never be web-accessible.
- **Dedicated Web Root**: Only `public/` is exposed to the web server.
- **Root `.htaccess`**: Contains `Options -Indexes` and `Require all denied` to immediately block web crawlers or misconfigured vhosts from accessing `/app`, `/config`, `/database`, `/storage`, or `/.env`.
- **Storage Protection**: Dedicated `.htaccess` inside `storage/logs/` and `storage/private/` denying all web traffic.

---

## 4. Cross-Cutting Technical Concerns

### 4.1 Error Handling & Information Leakage
- In development (`APP_DEBUG=true`), errors are displayed with helpful context for local developers.
- In production (`APP_DEBUG=false`), all unhandled exceptions are caught by the front controller, logged to `storage/logs/app.log`, and the user is presented with a friendly `500 Internal Server Error` page. Internal directory paths, SQL queries, and environment secrets are never displayed.

### 4.2 Database Connectivity & Lifecycles
- Managed via `config/database.php` implementing a thread-safe singleton PDO instance.
- Emulated prepared statements are explicitly disabled (`PDO::ATTR_EMULATE_PREPARES => false`), forcing the database engine to parse and prepare queries natively.
- Connection failures fail fast and safely without leaking database passwords.

### 4.3 Database Transactions
Critical multi-table write operations (such as complaint status transitions with update records, or user registration with default role assignment) are wrapped within database transactions (`$db->beginTransaction()`, `$db->commit()`, `$db->rollBack()`).
