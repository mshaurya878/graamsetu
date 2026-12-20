# GraamSetu — Route Inventory & Access Control Matrix

## 1. Overview
All incoming web requests route through `public/index.php` and are resolved by `routes/web.php` via `app/Support/Router.php`. Middleware policies are strictly evaluated before invoking the target controller method.

---

## 2. Public Routes (No Authentication Required)

| Method | URI | Controller Action | Description | CSRF Protected |
|--------|-----|-------------------|-------------|:--------------:|
| `GET` | `/` | `HomeController::index()` | Landing page with categories, businesses, announcements | No |
| `GET` | `/services` | `ServiceController::index()` | Browse all public categories and services | No |
| `GET` | `/services/{slug}` | `ServiceController::show($slug)` | View single service details | No |
| `GET` | `/categories` | `CategoryController::index()` | List all active categories | No |
| `GET` | `/categories/{slug}` | `CategoryController::show($slug)` | View category detail and associated services | No |
| `GET` | `/businesses` | `BusinessController::publicIndex()` | Directory of approved local businesses | No |
| `GET` | `/businesses/{slug}` | `BusinessController::publicShow($slug)` | View approved business listing | No |
| `GET` | `/announcements` | `AnnouncementController::publicIndex()` | View archive of published announcements | No |
| `GET` | `/announcements/{slug}` | `AnnouncementController::publicShow($slug)` | View single published announcement | No |
| `GET` | `/search` | `SearchController::index()` | Universal search across services & businesses | No |
| `GET` | `/login` | `AuthController::showLogin()` | Display login form | No |
| `POST` | `/login` | `AuthController::processLogin()` | Authenticate user with lockout checking | **Yes** |
| `GET` | `/register` | `AuthController::showRegister()` | Display citizen registration form | No |
| `POST` | `/register` | `AuthController::processRegister()` | Register citizen account | **Yes** |
| `POST` | `/logout` | `AuthController::logout()` | Invalidate session and logout | **Yes** |
| `GET` | `/forgot-password` | `AuthController::showForgotPassword()` | Display password recovery form | No |
| `POST` | `/forgot-password` | `AuthController::processForgotPassword()`| Generate recovery token | **Yes** |
| `GET` | `/reset-password/{token}` | `AuthController::showResetPassword($token)` | Display password reset form | No |
| `POST` | `/reset-password` | `AuthController::processResetPassword()` | Reset password using token | **Yes** |

---

## 3. Citizen Routes (Authenticated — Any Role)

| Method | URI | Controller Action | Description | CSRF Protected |
|--------|-----|-------------------|-------------|:--------------:|
| `GET` | `/account` | `AccountController::profile()` | View personal profile | No |
| `POST` | `/account/update` | `AccountController::updateProfile()` | Update name or phone | **Yes** |
| `GET` | `/account/change-password` | `AccountController::showChangePassword()` | Display password change form | No |
| `POST` | `/account/change-password` | `AccountController::changePassword()` | Update account password | **Yes** |
| `GET` | `/complaints/submit` | `ComplaintController::showSubmit()` | Display grievance submission form | No |
| `POST` | `/complaints/submit` | `ComplaintController::processSubmit()` | Submit new grievance | **Yes** |
| `GET` | `/complaints/track` | `ComplaintController::trackIndex()` | View history of citizen's own complaints | No |
| `GET` | `/complaints/track/{ref}` | `ComplaintController::track($ref)` | Track complaint lifecycle & public notes | No |

---

## 4. Local Business Owner Routes (Requires `business_owner` or `admin`)

| Method | URI | Controller Action | Description | CSRF Protected |
|--------|-----|-------------------|-------------|:--------------:|
| `GET` | `/owner/dashboard` | `BusinessOwnerController::dashboard()` | Merchant overview dashboard | No |
| `GET` | `/owner/listings` | `BusinessOwnerController::myListings()` | List owner's businesses and statuses | No |
| `GET` | `/owner/listings/create` | `BusinessOwnerController::showCreate()` | Display business registration form | No |
| `POST` | `/owner/listings/create` | `BusinessOwnerController::processCreate()` | Create business listing (status: pending) | **Yes** |
| `GET` | `/owner/listings/{id}/edit` | `BusinessOwnerController::showEdit($id)` | Edit business listing (Ownership check) | No |
| `POST` | `/owner/listings/{id}/edit` | `BusinessOwnerController::processEdit($id)` | Update business listing | **Yes** |

---

## 5. Administrative Routes (Requires `admin` Role)

| Method | URI | Controller Action | Description | CSRF Protected |
|--------|-----|-------------------|-------------|:--------------:|
| `GET` | `/admin` | `AdminController::dashboard()` | Administrative metrics & activity overview | No |
| `GET` | `/admin/users` | `AdminController::users()` | Manage system users with pagination | No |
| `GET` | `/admin/users/{id}` | `AdminController::viewUser($id)` | Inspect detailed user profile & roles | No |
| `POST` | `/admin/users/{id}/status` | `AdminController::updateUserStatus($id)` | Change user status (active/suspended) | **Yes** |
| `POST` | `/admin/users/{id}/role` | `AdminController::updateUserRole($id)` | Assign user roles | **Yes** |
| `GET` | `/admin/categories` | `AdminController::categories()` | Manage category catalog | No |
| `POST` | `/admin/categories/create` | `AdminController::createCategory()` | Add new service category | **Yes** |
| `POST` | `/admin/categories/{id}/update` | `AdminController::updateCategory($id)` | Update category metadata | **Yes** |
| `POST` | `/admin/categories/{id}/toggle` | `AdminController::toggleCategory($id)` | Toggle category visibility | **Yes** |
| `GET` | `/admin/services` | `AdminController::services()` | Manage services catalog | No |
| `POST` | `/admin/services/create` | `AdminController::createService()` | Add new service entry | **Yes** |
| `POST` | `/admin/services/{id}/update` | `AdminController::updateService($id)` | Update existing service | **Yes** |
| `GET` | `/admin/businesses` | `AdminController::businesses()` | Review & moderate business listings | No |
| `POST` | `/admin/businesses/{id}/approve` | `AdminController::approveBusiness($id)` | Approve listing for public directory | **Yes** |
| `POST` | `/admin/businesses/{id}/reject` | `AdminController::rejectBusiness($id)` | Reject listing with required reason | **Yes** |
| `POST` | `/admin/businesses/{id}/suspend` | `AdminController::suspendBusiness($id)` | Suspend listing from public display | **Yes** |
| `GET` | `/admin/announcements` | `AdminController::announcements()` | Manage community announcements | No |
| `GET` | `/admin/announcements/create` | `AdminController::showCreateAnnouncement()` | Form to author announcement | No |
| `POST` | `/admin/announcements/create` | `AdminController::processCreateAnnouncement()` | Save announcement (draft or published) | **Yes** |
| `POST` | `/admin/announcements/{id}/publish` | `AdminController::publishAnnouncement($id)`| Publish announcement immediately | **Yes** |
| `POST` | `/admin/announcements/{id}/archive` | `AdminController::archiveAnnouncement($id)`| Archive announcement | **Yes** |
| `GET` | `/admin/complaints` | `AdminController::complaints()` | Administrative grievance console | No |
| `GET` | `/admin/complaints/{id}` | `AdminController::viewComplaint($id)` | Review complaint with dual timelines | No |
| `POST` | `/admin/complaints/{id}/update` | `AdminController::updateComplaint($id)` | Transition status & post notes | **Yes** |
| `GET` | `/admin/audit-log` | `AdminController::auditLog()` | Inspect administrative audit records | No |
| `GET` | `/admin/security-events` | `AdminController::securityEvents()` | Inspect authentication failure log | No |
| `GET` | `/admin/settings` | `AdminController::settings()` | View site settings | No |
| `POST` | `/admin/settings` | `AdminController::updateSettings()` | Update site configuration | **Yes** |
