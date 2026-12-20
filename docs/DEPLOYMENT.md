# GraamSetu — Local Development & Deployment Guide

## 1. System Requirements & Environment
- **Operating System**: Windows (tested with XAMPP 8.2) or Linux (Ubuntu 22.04 LTS / Debian 12).
- **Web Server**: Apache 2.4+ with `mod_rewrite` enabled.
- **PHP Runtime**: PHP 8.2+ (tested with PHP 8.2.12).
  - Required Extensions: `pdo`, `pdo_mysql`, `mbstring`, `json`, `openssl`, `session`.
- **Database Engine**: MariaDB 10.4+ or MySQL 8.0+.
- **Active Local Setup**:
  - XAMPP Location: `D:\xampp`
  - Apache Port: `80`
  - MariaDB Port: `3307`
  - Project Root: `D:\xampp\htdocs\graamsetu`
  - Web Access Entrypoint: `http://localhost/graamsetu/public/`

---

## 2. Step-by-Step Local Deployment

### Step 1: Environment Configuration
1. Navigate to the project root: `D:\xampp\htdocs\graamsetu`
2. Ensure `.env` is created from `.env.example`:
```ini
APP_NAME=GraamSetu
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost/graamsetu/public
APP_SECRET_KEY=<generate-64-char-hex-secret>

DB_HOST=127.0.0.1
DB_PORT=3307
DB_NAME=graamsetu_db
DB_USER=graamsetu_app
DB_PASS=<generate-random-db-password>

SESSION_LIFETIME=7200
SESSION_IDLE_TIMEOUT=1800
SESSION_COOKIE_SECURE=false
SESSION_COOKIE_SAMESITE=Lax
```

### Step 2: Verify System Environment
Run the CLI environment verification check:
```bash
D:\xampp\php\php.exe scripts\verify_environment.php
```

### Step 3: Run Database Migrations
Execute the migration runner:
```bash
D:\xampp\php\php.exe scripts\migrate.php
```
This prepares the `graamsetu_db` database, executes `001_create_initial_schema.sql` and `002_seed_roles_categories.sql`, and records the execution in `migrations`.

### Step 4: Administrator Account Bootstrap
Run the secure CLI setup script:
```bash
D:\xampp\php\php.exe scripts\setup.php
```
- If prompted, enter a strong password ($\ge 10$ characters, upper, lower, number, symbol), or pass `--generate-password` for a cryptographically secure random password.
- **Important**: The password will be displayed only once. The system will store only the bcrypt hash.
- **Zero-Storage Guarantee**: The plaintext password is never committed to code, configuration files, or logs.

### Step 5: Execute Automated Test Verification
Run the unified test runner:
```bash
D:\xampp\php\php.exe tests\run_all_tests.php
```
Ensure all 51 tests pass.

### Step 6: Access Application
- **Citizen Portal**: `http://localhost/graamsetu/public/`
- **Sign In**: `http://localhost/graamsetu/public/login`
- **Admin Panel**: `http://localhost/graamsetu/public/admin`

---

## 3. Production Hardening Checklist
Before exposing GraamSetu to a public domain:
1. Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
2. Generate a fresh 64-character hex secret for `APP_SECRET_KEY`.
3. Enable HTTPS on Apache and set `SESSION_COOKIE_SECURE=true`.
4. Point Apache `DocumentRoot` directly to the `public/` directory so `/graamsetu/public` is not visible in URLs.
5. Set secure database credentials with a restricted MySQL user instead of `root`.
6. Configure scheduled daily backups of `graamsetu_db` and upload assets.
