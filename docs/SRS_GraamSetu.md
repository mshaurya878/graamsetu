# Software Requirements Specification (SRS) — GraamSetu

**Standard**: ISO/IEC/IEEE 29148:2018  
**Project**: GraamSetu (Digital Bridge for Rural Communities)  
**Version**: 1.0.0  
**Status**: Baseline / Implemented  
**Date**: October 2026  
**Primary Architect / Maintainer**: Shaurya Mishra (`mishrashaurya556@gmail.com`)  

---

## 1. Document Control & Revision History

| Version | Date | Description | Author |
|---------|------|-------------|--------|
| 1.0.0   | 2026-10-22 | Initial baseline specification covering full functional and non-functional requirements. | Shaurya Mishra |

---

## 2. Introduction

### 2.1 Purpose
This Software Requirements Specification (SRS) defines the functional, non-functional, security, and interface requirements for **GraamSetu**, a production-oriented, full-stack community management platform. The platform connects rural citizens, local micro-enterprises, public utility service providers, and village administrative bodies into a unified, secure digital portal.

### 2.2 Scope
GraamSetu encompasses:
- Citizen registration, progressive lockout authentication, and profile self-service.
- Cataloging and discovery of public services categorized by essential community domains (Healthcare, Agriculture, Education, Transportation, Government Services, Local Markets).
- Local business directory with administrative moderation workflows.
- Public announcement broadcasting with scheduling and expiration control.
- Citizen grievance (complaint) submission, multi-stage status tracking, and public/internal timeline updates.
- Centralized administrative console for user lifecycle management, category/service authoring, listing review, and comprehensive audit and security event inspection.

### 2.3 Definitions, Acronyms, and Abbreviations
- **RBAC**: Role-Based Access Control
- **PDO**: PHP Data Objects
- **CSRF**: Cross-Site Request Forgery
- **XSS**: Cross-Site Scripting
- **IDOR**: Insecure Direct Object Reference
- **UUID**: Universally Unique Identifier (RFC 4122 v4)
- **RTM**: Requirements Traceability Matrix

---

## 3. Product Overview

### 3.1 Problem Statement
Rural communities frequently suffer from fragmented public service information, inaccessible local merchant directories, and opaque civic grievance workflows. Existing commercial social networks or complex municipal enterprise portals are often unsuitable due to bandwidth constraints, confusing navigation, lack of localized verification, and high operational costs.

### 3.2 Product Perspective
GraamSetu operates as a self-hosted, lightweight web application built with vanilla PHP 8.2+ and MariaDB/MySQL. It requires zero paid third-party dependencies, operates efficiently in low-resource environments (such as standard XAMPP deployments), and is accessible across all modern mobile and desktop browsers.

### 3.3 Stakeholders & User Classes
1. **Visitor (Unauthenticated)**: Can browse public service directories, verified business listings, and official village announcements.
2. **Citizen (Authenticated)**: Can submit community complaints, view real-time public updates on their own grievances, and manage their account profile.
3. **Business Owner (Authenticated)**: Can register and update business profiles, subject to administrative moderation before public indexing.
4. **Administrator (Authorized Staff)**: Oversees platform users, manages service taxonomies, moderates listings, updates complaints, and audits security events.

---

## 4. Functional Requirements

### 4.1 Authentication & Identity (FR-AUTH)
- **FR-AUTH-001 [High]**: The system shall permit new citizens to self-register with a unique username (3–50 chars), valid email address, full name, and strong password ($\ge 10$ characters, upper, lower, number, special symbol).
- **FR-AUTH-002 [High]**: The system shall authenticate users via either their username or email, verifying passwords against bcrypt hashes without exposing timing differences.
- **FR-AUTH-003 [High]**: The system shall enforce a progressive login lockout:
  - 3 consecutive failures: account locked for 5 minutes.
  - After expiry, next 3 failures: locked for 1 hour.
  - Subsequent failures: progressive 1-hour increments.
- **FR-AUTH-004 [High]**: The system shall present generic, non-enumerating error messages on failed logins (`"Invalid username or password."`).
- **FR-AUTH-005 [High]**: The system shall provide a secure, CLI-only first-run bootstrap tool (`scripts/setup.php`) to create the initial administrative account for Shaurya Mishra with a zero-storage password policy.
- **FR-AUTH-006 [Medium]**: The system shall terminate inactive sessions after 30 minutes of idle time and strictly terminate all sessions after 2 hours.
- **FR-AUTH-007 [High]**: The system shall regenerate session identifiers upon login to prevent session fixation attacks.

### 4.2 User Management (FR-USER)
- **FR-USER-001 [High]**: The system shall assign new registrants the `citizen` role by default.
- **FR-USER-002 [Medium]**: Authenticated users shall be able to update their full name and contact phone number.
- **FR-USER-003 [Medium]**: Authenticated users shall be able to change their password by validating their current password.
- **FR-USER-004 [High]**: Administrators shall be able to view paginated lists of all registered users, filter by status, and modify user account statuses (`active`, `pending`, `suspended`, `disabled`).
- **FR-USER-005 [High]**: Administrators shall be able to grant or revoke user roles without permitting self-demotion.

### 4.3 Service Catalog (FR-SERVICE)
- **FR-SERVICE-001 [High]**: The system shall categorize services under standard headings (Healthcare, Education, Agriculture, Transportation, Government Services, Local Markets).
- **FR-SERVICE-002 [High]**: The system shall present service directory cards with titles, descriptions, and contact information.
- **FR-SERVICE-003 [Medium]**: The system shall NOT include a redundant "Popular Services" section on the homepage, maintaining visual clean-room adherence.
- **FR-SERVICE-004 [High]**: Administrators shall be able to create, edit, and toggle active states of categories and services.

### 4.4 Business Directory & Moderation (FR-BUSINESS)
- **FR-BUSINESS-001 [High]**: Authorized business owners shall be able to create listings with name, category, locality, address, phone, email, and description.
- **FR-BUSINESS-002 [High]**: All newly created or significantly updated business listings shall default to `pending` moderation status.
- **FR-BUSINESS-003 [High]**: Only listings with status `approved` shall be displayed in public directories and search results.
- **FR-BUSINESS-004 [High]**: Administrators shall be able to approve, reject (with mandatory rejection reason), or suspend business listings.
- **FR-BUSINESS-005 [High]**: Business owners shall only be permitted to view and modify listings they own.

### 4.5 Grievance / Complaint Management (FR-COMPLAINT)
- **FR-COMPLAINT-001 [High]**: Authenticated citizens shall be able to submit grievances specifying complaint type, subject, description, location, and priority.
- **FR-COMPLAINT-002 [High]**: The system shall generate a unique reference number in format `GS-YYYY-XXXXXXXX` upon submission.
- **FR-COMPLAINT-003 [High]**: Citizens shall be able to track the lifecycle status of their own complaints (`submitted`, `under_review`, `in_progress`, `resolved`, `rejected`).
- **FR-COMPLAINT-004 [High]**: The system shall strictly prevent citizens from accessing complaints submitted by others (IDOR protection).
- **FR-COMPLAINT-005 [High]**: Administrators shall be able to update complaint status, append public progress messages, and attach private internal notes.
- **FR-COMPLAINT-006 [High]**: The citizen timeline view shall strictly exclude private administrative internal notes.

### 4.6 Public Announcements (FR-ANNOUNCE)
- **FR-ANNOUNCE-001 [High]**: Administrators shall be able to author and publish village announcements with title, summary, content, and optional expiration dates.
- **FR-ANNOUNCE-002 [High]**: The homepage shall display up to 3 recent published announcements with links to the full archive.
- **FR-ANNOUNCE-003 [Medium]**: Expired or draft announcements shall be suppressed from the public announcement feed.

### 4.7 Audit & Security Observability (FR-ADMIN)
- **FR-ADMIN-001 [High]**: The system shall log all critical administrative actions (approvals, rejections, role changes) to the `audit_logs` table with actor ID and sanitized metadata.
- **FR-ADMIN-002 [High]**: The system shall record authentication telemetry in `login_security_events` with SHA-256 hashed IP addresses.

---

## 5. Non-Functional Requirements

### 5.1 Security (NFR-SEC)
- All user inputs sanitized; all outputs context-escaped.
- Prepared SQL statements mandatory for all queries.
- CSRF protection active on all POST/PUT/DELETE requests.
- Sensitive files (`.env`, logs, dumps) inaccessible via web.
- Progressive lockout resistant to brute-force automated attacks.

### 5.2 Performance & Responsiveness (NFR-PERF)
- Server-side page generation target $< 150\text{ ms}$ under local execution.
- Zero client-side framework overhead; lightweight vanilla CSS and JS assets totaling $< 150\text{ KB}$ uncompressed.

### 5.3 Usability & Accessibility (NFR-USAB)
- Semantic HTML5 structure with skip-to-main-content accessibility link.
- High-contrast color palette: Deep green (`#1a6b3c`) on crisp white (`#ffffff`).
- Fully responsive across mobile, tablet, and desktop breakpoints.
