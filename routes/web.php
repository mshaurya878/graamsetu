<?php

/**
 * GraamSetu – Web Routes
 *
 * This file registers every HTTP route for the application and dispatches
 * the current request.  Routes are grouped into four tiers:
 *
 *   • Public      – accessible by anyone
 *   • Citizen     – logged-in users of any role
 *   • Owner       – business_owner or admin
 *   • Admin       – admin role only
 *
 * Auth middleware is enforced inline before each protected controller call so
 * that the check is co-located with the route definition and cannot be
 * accidentally bypassed by reordering dispatch logic.
 *
 * @package GraamSetu
 */

declare(strict_types=1);

use App\Support\Router;

// ---------------------------------------------------------------------------
// Instantiate the router
// ---------------------------------------------------------------------------

$router = new Router();

// ---------------------------------------------------------------------------
// Middleware helpers
//
// These closures are called inline inside route handlers for protected routes.
// They terminate the request (redirect or 403) if the check fails.
// ---------------------------------------------------------------------------

/**
 * Require the user to be logged in.
 * Redirects to /login with the current URL stored in the session so the user
 * can be returned after authentication.
 */
$requireAuth = static function (): void {
    if (!\App\Support\Session::isLoggedIn()) {
        \App\Support\Session::set('intended_url', $_SERVER['REQUEST_URI'] ?? '/');
        redirect('/login');
        exit;
    }
};

/**
 * Require the user to hold the business_owner or admin role.
 * Renders 403 if the check fails.
 */
$requireOwner = static function () use ($requireAuth): void {
    $requireAuth();
    if (!has_role('business_owner') && !has_role('admin')) {
        http_response_code(403);
        $view = APP_VIEWS . '/errors/403.php';
        if (file_exists($view)) {
            require $view;
        } else {
            echo '<h1>403 – Forbidden</h1><p>You do not have permission to access this page.</p>';
        }
        exit;
    }
};

/**
 * Require the admin role.
 * Renders 403 if the check fails.
 */
$requireAdmin = static function () use ($requireAuth): void {
    $requireAuth();
    if (!has_role('admin')) {
        http_response_code(403);
        $view = APP_VIEWS . '/errors/403.php';
        if (file_exists($view)) {
            require $view;
        } else {
            echo '<h1>403 – Forbidden</h1><p>Admin access required.</p>';
        }
        exit;
    }
};

// ---------------------------------------------------------------------------
// Controller loader helper
//
// Instantiates a controller class on demand (lazy loading).
// The autoloader registered in index.php resolves the file path.
// ---------------------------------------------------------------------------

/**
 * Return a freshly-instantiated controller.
 *
 * @param  class-string $class  Fully-qualified controller class name.
 * @return object
 */
$ctrl = static function (string $class): object {
    return new $class();
};

// =============================================================================
// PUBLIC ROUTES – no authentication required
// =============================================================================

// Home
$router->get('/', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\HomeController::class)->index();
});

// Services
$router->get('/services', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\ServiceController::class)->index();
});

$router->get('/services/{slug}', static function (string $slug) use ($ctrl): void {
    $ctrl(\App\Controllers\ServiceController::class)->show($slug);
});

$router->post('/services/{slug}/verify', static function (string $slug) use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\ServiceController::class)->verifyNeed($slug);
});

$router->post('/services/{slug}/confirm', static function (string $slug) use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\ServiceController::class)->confirmRequest($slug);
});

// Categories
$router->get('/categories', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\CategoryController::class)->index();
});

$router->get('/categories/{slug}', static function (string $slug) use ($ctrl): void {
    $ctrl(\App\Controllers\CategoryController::class)->show($slug);
});

// Businesses (public listing)
$router->get('/businesses', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\BusinessController::class)->publicIndex();
});

$router->get('/businesses/{slug}', static function (string $slug) use ($ctrl): void {
    $ctrl(\App\Controllers\BusinessController::class)->publicShow($slug);
});

// Announcements (public)
$router->get('/announcements', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AnnouncementController::class)->publicIndex();
});

$router->get('/announcements/{slug}', static function (string $slug) use ($ctrl): void {
    $ctrl(\App\Controllers\AnnouncementController::class)->publicShow($slug);
});

// Search
$router->get('/search', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\SearchController::class)->index();
});

// Authentication
$router->get('/csrf-token', static function (): void {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode(['token' => csrf_token()], JSON_UNESCAPED_SLASHES);
});

$router->get('/login', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->showLogin();
});

$router->post('/login', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->processLogin();
});

$router->get('/register', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->showRegister();
});

$router->post('/register', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->processRegister();
});

$router->post('/logout', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->logout();
});

// Password reset
$router->get('/forgot-password', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->showForgotPassword();
});

$router->post('/forgot-password', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->processForgotPassword();
});

$router->get('/reset-password/{token}', static function (string $token) use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->showResetPassword($token);
});

$router->post('/reset-password', static function () use ($ctrl): void {
    $ctrl(\App\Controllers\AuthController::class)->processResetPassword();
});

$router->post('/reset-password/{token}', static function (string $token) use ($ctrl): void {
    if (empty($_POST['token'])) {
        $_POST['token'] = $token;
    }
    $ctrl(\App\Controllers\AuthController::class)->processResetPassword();
});

// =============================================================================
// CITIZEN ROUTES – any authenticated user
// =============================================================================

// Dashboard (role-based redirect)
$router->get('/dashboard', static function () use ($requireAuth): void {
    $requireAuth();
    $roles = (array)(\App\Support\Session::get('roles') ?? \App\Support\Session::get('user_roles') ?? []);
    $role = \App\Support\Session::get('user_role') ?? \App\Support\Session::get('role');
    if ($role === 'admin' || in_array('admin', $roles, true)) {
        redirect('/admin');
    } elseif ($role === 'business_owner' || in_array('business_owner', $roles, true)) {
        redirect('/owner/dashboard');
    } else {
        redirect('/account');
    }
});

// Account management
$router->get('/account', static function () use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\AccountController::class)->profile();
});

$router->post('/account/update', static function () use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\AccountController::class)->updateProfile();
});

$router->get('/account/change-password', static function () use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\AccountController::class)->showChangePassword();
});

$router->post('/account/change-password', static function () use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\AccountController::class)->changePassword();
});

// Complaints
$router->get('/complaints/submit', static function () use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\ComplaintController::class)->showSubmit();
});

$router->post('/complaints/submit', static function () use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\ComplaintController::class)->processSubmit();
});

$router->get('/complaints/track', static function () use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\ComplaintController::class)->trackIndex();
});

$router->get('/complaints/track/{reference}', static function (string $reference) use ($ctrl, $requireAuth): void {
    $requireAuth();
    $ctrl(\App\Controllers\ComplaintController::class)->track($reference);
});

// =============================================================================
// BUSINESS OWNER ROUTES – business_owner or admin
// =============================================================================

$router->get('/owner/dashboard', static function () use ($ctrl, $requireOwner): void {
    $requireOwner();
    $ctrl(\App\Controllers\BusinessOwnerController::class)->dashboard();
});

$router->get('/owner/listings', static function () use ($ctrl, $requireOwner): void {
    $requireOwner();
    $ctrl(\App\Controllers\BusinessOwnerController::class)->myListings();
});

$router->get('/owner/listings/create', static function () use ($ctrl, $requireOwner): void {
    $requireOwner();
    $ctrl(\App\Controllers\BusinessOwnerController::class)->showCreate();
});

$router->post('/owner/listings/create', static function () use ($ctrl, $requireOwner): void {
    $requireOwner();
    $ctrl(\App\Controllers\BusinessOwnerController::class)->processCreate();
});

$router->get('/owner/listings/{id}/edit', static function (string $id) use ($ctrl, $requireOwner): void {
    $requireOwner();
    $ctrl(\App\Controllers\BusinessOwnerController::class)->showEdit((int)$id);
});

$router->post('/owner/listings/{id}/edit', static function (string $id) use ($ctrl, $requireOwner): void {
    $requireOwner();
    $ctrl(\App\Controllers\BusinessOwnerController::class)->processEdit((int)$id);
});

// =============================================================================
// ADMIN ROUTES – admin role only
// =============================================================================

// Dashboard
$router->get('/admin', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->dashboard();
});

$router->get('/admin/dashboard', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->dashboard();
});

// --- Users ---
$router->get('/admin/users', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->users();
});

$router->get('/admin/users/{id}', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->viewUser((int)$id);
});

$router->post('/admin/users/{id}/approve', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->approveUser((int)$id);
});

$router->post('/admin/users/{id}/status', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->updateUserStatus((int)$id);
});

$router->post('/admin/users/{id}/role', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->updateUserRole((int)$id);
});

// --- Categories ---
$router->get('/admin/categories', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->categories();
});

$router->post('/admin/categories/create', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->createCategory();
});

$router->post('/admin/categories/{id}/update', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->updateCategory((int)$id);
});

$router->post('/admin/categories/{id}/toggle', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->toggleCategory((int)$id);
});

// --- Services ---
$router->get('/admin/services', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->services();
});

$router->post('/admin/services/create', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->createService();
});

$router->post('/admin/services/{id}/update', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->updateService((int)$id);
});

// --- Businesses (admin moderation) ---
$router->get('/admin/businesses', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->businesses();
});

$router->post('/admin/businesses/{id}/approve', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->approveBusiness((int)$id);
});

$router->post('/admin/businesses/{id}/reject', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->rejectBusiness((int)$id);
});

$router->post('/admin/businesses/{id}/suspend', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->suspendBusiness((int)$id);
});

// --- Announcements ---
$router->get('/admin/announcements', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->announcements();
});

$router->get('/admin/announcements/create', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->showCreateAnnouncement();
});

$router->post('/admin/announcements/create', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->processCreateAnnouncement();
});

$router->post('/admin/announcements/{id}/publish', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->publishAnnouncement((int)$id);
});

$router->post('/admin/announcements/{id}/archive', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->archiveAnnouncement((int)$id);
});

// --- Complaints (admin view) ---
$router->get('/admin/complaints', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->complaints();
});

$router->get('/admin/complaints/{id}', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->viewComplaint((int)$id);
});

$router->post('/admin/complaints/{id}/update', static function (string $id) use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->updateComplaint((int)$id);
});

// --- Audit & Security ---
$router->get('/admin/audit-log', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->auditLog();
});

$router->get('/admin/security-events', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->securityEvents();
});

// --- Settings ---
$router->get('/admin/settings', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->settings();
});

$router->post('/admin/settings', static function () use ($ctrl, $requireAdmin): void {
    $requireAdmin();
    $ctrl(\App\Controllers\AdminController::class)->updateSettings();
});

// =============================================================================
// HYBRID API FIREWALL ROUTES (v1)
// =============================================================================
$apiRoutes = require APP_ROOT . '/routes/api.php';
$apiRoutes($router);

// =============================================================================
// DISPATCH
//
// Pass 404 and 403 handlers so the router can render proper error pages even
// when no controller is involved (e.g. route simply not found).
// =============================================================================

$router->dispatch(
    // 404 – Not Found
    static function (): void {
        http_response_code(404);
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_contains($uri, '/api/') || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))) {
            header('Content-Type: application/json; charset=UTF-8');
            header('X-Content-Type-Options: nosniff');
            echo json_encode([
                'error'       => true,
                'code'        => 'not_found',
                'message'     => 'API endpoint not found.',
                'status_code' => 404,
                'timestamp'   => time(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            return;
        }

        $view = APP_VIEWS . '/errors/404.php';
        if (file_exists($view)) {
            require $view;
        } else {
            echo '<h1>404 – Page Not Found</h1>';
            echo '<p>The page you are looking for does not exist.</p>';
        }
    },
    // 403 – Forbidden (router itself won't call this, but it is wired in for
    // future use if dispatch() gains method-not-allowed detection, etc.)
    static function (): void {
        http_response_code(403);
        $view = APP_VIEWS . '/errors/403.php';
        if (file_exists($view)) {
            require $view;
        } else {
            echo '<h1>403 – Forbidden</h1>';
            echo '<p>You do not have permission to access this resource.</p>';
        }
    }
);
