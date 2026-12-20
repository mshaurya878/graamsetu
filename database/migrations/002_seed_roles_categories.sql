-- =============================================================================
-- GraamSetu – Migration 002
-- Description : Seed initial reference data.
--               Inserts roles, categories, services, and site_settings.
--               Safe to re-run – uses INSERT IGNORE / ON DUPLICATE KEY UPDATE.
-- Version     : 002
-- Depends on  : 001_create_initial_schema.sql (all tables must exist)
-- Author      : GraamSetu Engineering
-- Created     : 2026-10-22
--
-- Run order   : Apply migrations in ascending numeric order.
--               Never modify a committed migration; create a new one instead.
--
-- Usage:
--   mysql -u root graamsetu < 002_seed_roles_categories.sql
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ---------------------------------------------------------------------------
-- ROLES
-- Idempotent: INSERT IGNORE skips rows that already exist.
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `roles` (`id`, `name`, `description`) VALUES
    (1, 'citizen',        'Regular citizen who can browse services and file complaints'),
    (2, 'business_owner', 'Registered business owner who can manage business listings'),
    (3, 'admin',          'Platform administrator with full management access');

-- ---------------------------------------------------------------------------
-- CATEGORIES
-- Idempotent: ON DUPLICATE KEY UPDATE refreshes mutable fields only.
-- ---------------------------------------------------------------------------
INSERT INTO `categories`
    (`id`, `name`, `slug`, `description`, `icon_key`, `display_order`, `status`)
VALUES
    (1, 'Healthcare',
        'healthcare',
        'Medical services, hospitals, health centres, vaccination drives, and public health schemes available in rural areas.',
        'heart-pulse',
        1, 'active'),

    (2, 'Education',
        'education',
        'Schools, anganwadis, scholarship schemes, adult literacy programmes, and vocational training opportunities.',
        'academic-cap',
        2, 'active'),

    (3, 'Agriculture',
        'agriculture',
        'Farming support services including soil testing, fertiliser subsidies, irrigation schemes, and crop insurance.',
        'leaf',
        3, 'active'),

    (4, 'Transportation',
        'transportation',
        'Rural bus routes, road repair helplines, ferry services, and government transport pass schemes.',
        'truck',
        4, 'active'),

    (5, 'Government Services',
        'government-services',
        'Aadhaar, ration card, birth/death certificates, land records, pension disbursement, and other official services.',
        'building-library',
        5, 'active'),

    (6, 'Local Markets',
        'local-markets',
        'Weekly haats, mandi prices, APMC centres, cold-storage facilities, and cooperative selling outlets.',
        'shopping-bag',
        6, 'active')

ON DUPLICATE KEY UPDATE
    `name`          = VALUES(`name`),
    `description`   = VALUES(`description`),
    `icon_key`      = VALUES(`icon_key`),
    `display_order` = VALUES(`display_order`),
    `status`        = VALUES(`status`);

-- ---------------------------------------------------------------------------
-- SERVICES  (3 per category = 18 total)
-- Idempotent: ON DUPLICATE KEY UPDATE refreshes mutable fields.
-- Slug is the natural unique key – any slug collision updates the row.
-- ---------------------------------------------------------------------------
INSERT INTO `services`
    (`category_id`, `title`, `slug`, `description`, `contact_info`, `status`)
VALUES

    -- -----------------------------------------------------------------------
    -- Healthcare (category_id = 1)
    -- -----------------------------------------------------------------------
    (1,
     'Primary Health Centre (PHC)',
     'primary-health-centre',
     'Government-run primary health centres providing basic outpatient care, maternal health services, immunisation, and minor emergency treatment free of charge to all citizens.',
     'District CMO helpline: 1800-XXX-0001',
     'active'),

    (1,
     'Jan Aushadhi Generic Medicine Store',
     'jan-aushadhi-generic-medicine-store',
     'Pradhan Mantri Bhartiya Janaushadhi Pariyojana outlets offering quality generic medicines at up to 90 % lower cost than branded equivalents.',
     'PMBJP helpline: 1800-111-255',
     'active'),

    (1,
     'National Health Mission – Vaccination Drive',
     'nhm-vaccination-drive',
     'Routine immunisation camps and pulse polio sessions organised under the National Health Mission. Covers children, pregnant women, and senior citizens.',
     'NHM State office: 1800-XXX-0002',
     'active'),

    -- -----------------------------------------------------------------------
    -- Education (category_id = 2)
    -- -----------------------------------------------------------------------
    (2,
     'Anganwadi Early Childhood Care Centre',
     'anganwadi-early-childhood-care',
     'ICDS-run centres providing pre-school education, supplementary nutrition, health check-ups, and immunisation for children aged 0–6 years and nursing mothers.',
     'ICDS district office: 1800-XXX-0010',
     'active'),

    (2,
     'Samagra Shiksha – Mid-Day Meal Scheme',
     'samagra-shiksha-mid-day-meal',
     'Free hot cooked meals provided to government school students (Class 1–8) to improve attendance, reduce classroom hunger, and support nutritional outcomes.',
     'School education dept: 1800-XXX-0011',
     'active'),

    (2,
     'National Scholarship Portal (NSP) – Pre-Matric & Post-Matric',
     'national-scholarship-portal',
     'Single-window scholarships for SC/ST/OBC/Minority and economically weaker section students at pre-matric, post-matric, and merit-cum-means levels.',
     'NSP helpdesk: 0120-6619540',
     'active'),

    -- -----------------------------------------------------------------------
    -- Agriculture (category_id = 3)
    -- -----------------------------------------------------------------------
    (3,
     'Soil Health Card Scheme',
     'soil-health-card-scheme',
     'Free soil testing conducted by Krishi Vigyan Kendras to provide farmers with a Soil Health Card recommending appropriate fertilisers and micro-nutrients crop-wise.',
     'Krishi dept helpline: 1800-XXX-0020',
     'active'),

    (3,
     'PM Fasal Bima Yojana – Crop Insurance',
     'pm-fasal-bima-yojana',
     'Subsidised crop insurance covering yield loss due to natural calamities, pests, and diseases. Premium as low as 1.5 % for rabi and 2 % for kharif crops.',
     'Insurance helpline: 1800-200-7710',
     'active'),

    (3,
     'Pradhan Mantri Kisan Samman Nidhi (PM-KISAN)',
     'pm-kisan-samman-nidhi',
     'Direct income support of ₹6,000 per year paid in three equal instalments directly into the bank accounts of eligible farmer families.',
     'PM-KISAN helpdesk: 011-24300606',
     'active'),

    -- -----------------------------------------------------------------------
    -- Transportation (category_id = 4)
    -- -----------------------------------------------------------------------
    (4,
     'Rural Bus Service – State RTC',
     'rural-bus-service-state-rtc',
     'State Road Transport Corporation bus routes connecting villages to block headquarters, district centres, and railway stations on scheduled timetables.',
     'RTC inquiry: 1800-XXX-0030',
     'active'),

    (4,
     'PMGSY – Pradhan Mantri Gram Sadak Yojana Helpline',
     'pmgsy-helpline',
     'Report damaged rural roads, potholes, or missing all-weather connectivity under PMGSY to the district programme implementation unit.',
     'PMGSY grievance: 1800-XXX-0031',
     'active'),

    (4,
     'Government Transport Pass Scheme',
     'government-transport-pass-scheme',
     'Subsidised monthly/annual bus passes for daily-wage workers, students, senior citizens, and persons with disabilities on state bus routes.',
     'Pass enquiry: 1800-XXX-0032',
     'active'),

    -- -----------------------------------------------------------------------
    -- Government Services (category_id = 5)
    -- -----------------------------------------------------------------------
    (5,
     'Aadhaar Enrolment & Update Centre',
     'aadhaar-enrolment-update-centre',
     'Authorised Aadhaar Seva Kendra for new enrolments, address/mobile/biometric updates, and reprint of Aadhaar letters at government-approved rates.',
     'UIDAI helpline: 1947',
     'active'),

    (5,
     'Ration Card & PDS – Fair Price Shop Grievance',
     'ration-card-pds-grievance',
     'Apply for new ration cards, add/remove beneficiaries, check PDS entitlements, and file grievances against fair-price shop dealers through the food department portal.',
     'Food dept helpline: 1967',
     'active'),

    (5,
     'Revenue & Land Records – Tehsildar Office',
     'revenue-land-records-tehsildar',
     'Obtain certified copies of khasra/khatauni, mutation entries, caste certificates, income certificates, and domicile certificates from the Tehsildar office.',
     'Revenue dept: 1800-XXX-0050',
     'active'),

    -- -----------------------------------------------------------------------
    -- Local Markets (category_id = 6)
    -- -----------------------------------------------------------------------
    (6,
     'Weekly Haat – Village Market Directory',
     'weekly-haat-village-market',
     'Directory of scheduled weekly haats (village fairs) in the district – dates, locations, commodities traded, and contact persons for stall bookings.',
     'District haat committee: 1800-XXX-0060',
     'active'),

    (6,
     'APMC Mandi – Daily Wholesale Price Board',
     'apmc-mandi-daily-price-board',
     'Real-time and historical wholesale prices for major agricultural commodities at APMC-regulated mandis. Helps farmers make informed selling decisions.',
     'APMC mandi secretary: 1800-XXX-0061',
     'active'),

    (6,
     'Cold Storage & Warehousing Facility Locator',
     'cold-storage-warehousing-locator',
     'Searchable directory of government-empanelled cold-storage units and dry warehouses accepting farmer produce for short or long-term storage at regulated tariffs.',
     'Warehousing corp: 1800-XXX-0062',
     'active')

ON DUPLICATE KEY UPDATE
    `category_id`  = VALUES(`category_id`),
    `title`        = VALUES(`title`),
    `description`  = VALUES(`description`),
    `contact_info` = VALUES(`contact_info`),
    `status`       = VALUES(`status`);

-- ---------------------------------------------------------------------------
-- SITE SETTINGS
-- Idempotent: ON DUPLICATE KEY UPDATE refreshes value and public flag.
-- ---------------------------------------------------------------------------
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `is_public`)
VALUES
    ('site_name',      'GraamSetu', 1),
    ('setup_complete', '0',         0)
ON DUPLICATE KEY UPDATE
    `setting_value` = VALUES(`setting_value`),
    `is_public`     = VALUES(`is_public`);

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- END OF MIGRATION 002
-- =============================================================================
