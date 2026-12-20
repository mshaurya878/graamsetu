# GraamSetu — Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ user_roles : "assigned"
    roles ||--o{ user_roles : "belongs_to"
    users ||--o{ businesses : "owns"
    categories ||--o{ businesses : "categorizes"
    categories ||--o{ services : "contains"
    users ||--o{ announcements : "creates"
    users ||--o{ complaints : "submits"
    users ||--o{ complaints : "assigned_to"
    complaints ||--o{ complaint_updates : "has_timeline"
    users ||--o{ complaint_updates : "updates"
    users ||--o{ login_security_events : "attempts"
    users ||--o{ audit_logs : "actions"
    users ||--o{ password_reset_tokens : "requests"
    users ||--o{ email_verification_tokens : "verifies"

    users {
        bigint_unsigned id PK
        char_36 public_id UK
        varchar_60 username UK
        varchar_255 email UK
        varchar_255 password_hash
        varchar_120 full_name
        varchar_20 phone
        enum status
        datetime email_verified_at
        datetime last_login_at
        datetime password_changed_at
        datetime created_at
        datetime updated_at
    }

    roles {
        tinyint_unsigned id PK
        enum name UK
        varchar_255 description
        datetime created_at
    }

    user_roles {
        bigint_unsigned user_id PK, FK
        tinyint_unsigned role_id PK, FK
        datetime assigned_at
        bigint_unsigned assigned_by FK
    }

    categories {
        int_unsigned id PK
        varchar_100 name
        varchar_110 slug UK
        text description
        varchar_50 icon_key
        smallint display_order
        enum status
        datetime created_at
        datetime updated_at
    }

    services {
        int_unsigned id PK
        int_unsigned category_id FK
        varchar_150 title
        varchar_160 slug UK
        text description
        varchar_255 contact_info
        enum status
        datetime created_at
        datetime updated_at
    }

    businesses {
        int_unsigned id PK
        bigint_unsigned owner_user_id FK
        int_unsigned category_id FK
        varchar_150 business_name
        varchar_160 slug UK
        text description
        text address
        varchar_100 locality
        varchar_20 contact_phone
        varchar_255 contact_email
        varchar_255 website
        varchar_500 image_path
        enum moderation_status
        bigint_unsigned reviewed_by FK
        datetime reviewed_at
        text rejection_reason
        datetime created_at
        datetime updated_at
    }

    complaints {
        int_unsigned id PK
        varchar_20 reference_number UK
        bigint_unsigned submitted_by FK
        varchar_60 complaint_type
        varchar_200 subject
        longtext description
        varchar_200 location
        enum priority
        enum status
        bigint_unsigned assigned_to FK
        datetime created_at
        datetime updated_at
        datetime resolved_at
    }

    complaint_updates {
        int_unsigned id PK
        int_unsigned complaint_id FK
        bigint_unsigned updated_by FK
        enum previous_status
        enum new_status
        text public_message
        text internal_note
        datetime created_at
    }

    announcements {
        int_unsigned id PK
        varchar_200 title
        varchar_210 slug UK
        varchar_500 summary
        longtext content
        enum pub_status
        datetime published_at
        datetime expires_at
        bigint_unsigned created_by FK
        datetime created_at
        datetime updated_at
    }

    login_security_events {
        bigint_unsigned id PK
        varchar_60 username_attempted
        bigint_unsigned user_id FK
        enum event_type
        tinyint_1 success
        varchar_64 ip_hash
        datetime created_at
    }

    audit_logs {
        bigint_unsigned id PK
        bigint_unsigned actor_user_id FK
        varchar_100 action
        varchar_60 resource_type
        varchar_60 resource_id
        json metadata
        varchar_36 request_id
        datetime created_at
    }

    site_settings {
        int_unsigned id PK
        varchar_100 setting_key UK
        text setting_value
        tinyint_1 is_public
        datetime updated_at
    }
```
