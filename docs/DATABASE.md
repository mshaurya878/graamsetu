# GraamSetu — Database Architecture & Data Dictionary

## 1. Overview
- **Database Engine**: MariaDB 10.4.32 / MySQL 8.x compatible.
- **Port**: 3307 (Configured in `.env` to accommodate local XAMPP configuration).
- **Database Name**: `graamsetu_db`
- **Default Character Set**: `utf8mb4`
- **Default Collation**: `utf8mb4_unicode_ci`
- **Storage Engine**: `InnoDB` (for ACID transactional compliance and foreign key enforcement).

---

## 2. Table Catalog

| Table Name | Primary Key | Description |
|------------|-------------|-------------|
| `users` | `id` (BIGINT UNSIGNED) | System identity records with bcrypt password hashes and security timestamps. |
| `roles` | `id` (TINYINT UNSIGNED) | RBAC role definitions (`citizen`, `business_owner`, `admin`). |
| `user_roles` | (`user_id`, `role_id`) | Composite join table mapping users to their granted security roles. |
| `categories` | `id` (INT UNSIGNED) | Civic and commerce taxonomy categories with URL slugs. |
| `services` | `id` (INT UNSIGNED) | Public and community services assigned to categories. |
| `businesses` | `id` (INT UNSIGNED) | Local enterprise listings owned by users, subject to moderation. |
| `announcements`| `id` (INT UNSIGNED) | Official village notices with publication workflows. |
| `complaints` | `id` (INT UNSIGNED) | Citizen grievance records tracked via unique `reference_number`. |
| `complaint_updates` | `id` (INT UNSIGNED) | Progress updates on complaints featuring dual public/internal messaging channels. |
| `login_security_events` | `id` (BIGINT UNSIGNED) | Authentication telemetry log powering the progressive lockout engine. |
| `audit_logs` | `id` (BIGINT UNSIGNED) | Administrative change log with actor attribution and JSON metadata. |
| `password_reset_tokens` | `id` (INT UNSIGNED) | Cryptographically secure tokens for password recovery flows. |
| `email_verification_tokens` | `id` (INT UNSIGNED) | Tokens for optional account email verification. |
| `site_settings` | `id` (INT UNSIGNED) | Dynamic key-value application configuration store. |
| `migrations` | `id` (INT UNSIGNED) | Schema version migration execution tracking table. |

---

## 3. Detailed Data Dictionary

### 3.1 `users`
- `id`: BIGINT UNSIGNED, AUTO_INCREMENT, Primary Key
- `public_id`: CHAR(36), NOT NULL, UNIQUE (UUIDv4 for public/API exposure)
- `username`: VARCHAR(60), NOT NULL, UNIQUE (Alphanumeric login identifier)
- `email`: VARCHAR(255), NOT NULL, UNIQUE
- `password_hash`: VARCHAR(255), NOT NULL (Bcrypt hash)
- `full_name`: VARCHAR(120), NOT NULL
- `phone`: VARCHAR(20), NULL
- `status`: ENUM('active', 'pending', 'suspended', 'disabled'), DEFAULT 'pending'
- `email_verified_at`: DATETIME, NULL
- `last_login_at`: DATETIME, NULL
- `password_changed_at`: DATETIME, NULL
- `created_at`: DATETIME, DEFAULT CURRENT_TIMESTAMP
- `updated_at`: DATETIME, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.2 `businesses`
- `id`: INT UNSIGNED, AUTO_INCREMENT, Primary Key
- `owner_user_id`: BIGINT UNSIGNED, NOT NULL, FK $\to$ `users(id)` ON DELETE RESTRICT
- `category_id`: INT UNSIGNED, NOT NULL, FK $\to$ `categories(id)` ON DELETE RESTRICT
- `business_name`: VARCHAR(150), NOT NULL
- `slug`: VARCHAR(160), NOT NULL, UNIQUE
- `description`: TEXT, NULL
- `address`: TEXT, NULL
- `locality`: VARCHAR(100), NULL
- `contact_phone`: VARCHAR(20), NULL
- `contact_email`: VARCHAR(255), NULL
- `website`: VARCHAR(255), NULL
- `image_path`: VARCHAR(500), NULL
- `moderation_status`: ENUM('pending', 'approved', 'rejected', 'suspended'), DEFAULT 'pending'
- `reviewed_by`: BIGINT UNSIGNED, NULL, FK $\to$ `users(id)`
- `reviewed_at`: DATETIME, NULL
- `rejection_reason`: TEXT, NULL
- `created_at`: DATETIME, DEFAULT CURRENT_TIMESTAMP
- `updated_at`: DATETIME, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.3 `complaints`
- `id`: INT UNSIGNED, AUTO_INCREMENT, Primary Key
- `reference_number`: VARCHAR(20), NOT NULL, UNIQUE (Format: `GS-YYYY-XXXXXXXX`)
- `submitted_by`: BIGINT UNSIGNED, NOT NULL, FK $\to$ `users(id)`
- `complaint_type`: VARCHAR(60), NOT NULL
- `subject`: VARCHAR(200), NOT NULL
- `description`: LONGTEXT, NOT NULL
- `location`: VARCHAR(200), NULL
- `priority`: ENUM('low', 'medium', 'high', 'urgent'), DEFAULT 'medium'
- `status`: ENUM('submitted', 'under_review', 'in_progress', 'resolved', 'rejected'), DEFAULT 'submitted'
- `assigned_to`: BIGINT UNSIGNED, NULL, FK $\to$ `users(id)`
- `created_at`: DATETIME, DEFAULT CURRENT_TIMESTAMP
- `updated_at`: DATETIME, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- `resolved_at`: DATETIME, NULL

---

## 4. Migration & Seeding Procedures
- Migrations are maintained in `database/migrations/`:
  - `001_create_initial_schema.sql`: Complete DDL creating all 14 core tables with constraints and indexes.
  - `002_seed_roles_categories.sql`: Seed data inserting default roles, 6 categories, 18 initial services, and baseline settings.
- The CLI migration runner `scripts/migrate.php` tracks executed scripts in the `migrations` table and ensures idempotency.
