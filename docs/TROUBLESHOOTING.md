# GraamSetu — Troubleshooting & Operational Runbook

## 1. Database Connection Issues

### Problem: `SQLSTATE[HY000] [2002] Connection refused`
- **Cause**: MariaDB/MySQL service is not running or the port in `.env` is incorrect.
- **Resolution**:
  1. Open XAMPP Control Panel at `D:\xampp\xampp-control.exe` and confirm MySQL is running.
  2. Verify which port MariaDB is listening on (default XAMPP is often 3306, but in customized or multi-service environments, it may be 3307).
  3. Update `DB_PORT=3307` in `D:\xampp\htdocs\graamsetu\.env`.
  4. Test connectivity via CLI: `D:\xampp\php\php.exe scripts\verify_environment.php`.

---

## 2. Apache & Web Server Routing Issues

### Problem: `403 Forbidden` when accessing `http://localhost/graamsetu/public/`
- **Cause**: Root `.htaccess` or `public/.htaccess` file permissions issue.
- **Resolution**:
  1. Confirm that `public/.htaccess` includes `Require all granted`.
  2. Confirm that the root `.htaccess` allows public traffic into `public/` while restricting access to internal subdirectories.

### Problem: `404 Not Found` when navigating to subpages (e.g. `/services`, `/login`)
- **Cause**: Apache `mod_rewrite` is not enabled, or `AllowOverride All` is missing in `httpd.conf`.
- **Resolution**:
  1. Open `D:\xampp\apache\conf\httpd.conf`.
  2. Ensure `LoadModule rewrite_module modules/mod_rewrite.so` is uncommented.
  3. Ensure `<Directory "D:/xampp/htdocs">` has `AllowOverride All`.
  4. Restart Apache.

---

## 3. Authentication & Lockout Issues

### Problem: "Account is temporarily locked due to multiple failed login attempts."
- **Cause**: The account exceeded 3 consecutive failed login attempts, triggering progressive lockout.
- **Resolution**:
  1. Wait for the lockout timer to expire (5 minutes for 1st tier, 1 hour for 2nd tier).
  2. As an administrator, you can inspect the lockout status via `/admin/security-events`.
  3. To reset lock status via CLI for emergency administrative access:
     Connect to MariaDB and insert a `login_success` event for that username or delete recent failed records:
     ```sql
     INSERT INTO login_security_events (username_attempted, event_type, success, created_at)
     VALUES ('shaurya_mishra', 'login_success', 1, NOW());
     ```

---

## 4. Environment Verification & Diagnostics
Run the diagnostic suite anytime to verify integrity:
```bash
# 1. Environment and file permissions check
D:\xampp\php\php.exe scripts\verify_environment.php

# 2. Master test runner
D:\xampp\php\php.exe tests\run_all_tests.php
```
Logs are continuously maintained at:
`D:\xampp\htdocs\graamsetu\storage\logs\app.log`
