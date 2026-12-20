<?php

/**
 * GraamSetu – Front Controller
 *
 * Every HTTP request to the application passes through this single entry point.
 * Responsibilities:
 *   1. Define application-wide path constants
 *   2. Load helper functions and configuration
 *   3. Register a PSR-4–style class autoloader for the app/ namespace
 *   4. Start the secure session
 *   5. Dispatch the request through the router (routes/web.php)
 *
 * @package GraamSetu
 */

declare(strict_types=1);

// =============================================================================
// 1. Path constants
// =============================================================================

/** Absolute path to the project root (one level above public/) */
define('APP_ROOT',    dirname(__DIR__));

/** Absolute path to the public web root (this directory) */
define('APP_PUBLIC',  __DIR__);

/** Absolute path to the writable storage directory */
define('APP_STORAGE', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');

/** Absolute path to Blade / PHP view templates */
define('APP_VIEWS',   APP_ROOT . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views');

/** Absolute path to application log files */
define('APP_LOGS',    APP_STORAGE . DIRECTORY_SEPARATOR . 'logs');

// =============================================================================
// 2. Helper functions & application configuration
// =============================================================================

require_once APP_ROOT . '/app/Support/helpers.php';
require_once APP_ROOT . '/config/app.php';

$appDebug = (bool) config('app.debug', false);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('display_startup_errors', $appDebug ? '1' : '0');

if (!$appDebug) {
    set_exception_handler(static function (\Throwable $e): void {
        log_error('Unhandled exception', [
            'message' => $e->getMessage(),
            'file'    => basename($e->getFile()),
            'line'    => $e->getLine(),
        ]);
        if (!headers_sent()) {
            http_response_code(500);
        }
        echo '<h1>500 Internal Server Error</h1><p>An unexpected error occurred. Please try again later.</p>';
        exit(1);
    });
}

// =============================================================================
// 3. PSR-4–style class autoloader
//
// Maps the root namespace "App\" to the app/ directory.
// Example: App\Controllers\HomeController → app/Controllers/HomeController.php
// =============================================================================

spl_autoload_register(static function (string $class): void {
    // Only handle classes under the App\ namespace
    if (!str_starts_with($class, 'App\\')) {
        return;
    }

    // Convert namespace separators to directory separators and strip "App\"
    $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, 4));
    $file     = APP_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $relative . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// =============================================================================
// 4. Secure session initialisation
// =============================================================================

require_once APP_ROOT . '/app/Support/Session.php';
\App\Support\Session::start();

// Synchronize authenticated session state with database
if (!empty($_SESSION['user_id'])) {
    try {
        require_once APP_ROOT . '/config/database.php';
        $syncDb = Database::getConnection();
        $syncStmt = $syncDb->prepare('
            SELECT u.id, u.username, u.full_name, u.email, u.status,
                   GROUP_CONCAT(r.name) as role_names
            FROM users u
            LEFT JOIN user_roles ur ON u.id = ur.user_id
            LEFT JOIN roles r ON ur.role_id = r.id
            WHERE u.id = ?
            GROUP BY u.id
        ');
        $syncStmt->execute([(int)$_SESSION['user_id']]);
        $uData = $syncStmt->fetch(\PDO::FETCH_ASSOC);
        if ($uData && ($uData['status'] ?? '') === 'active') {
            $rolesList = !empty($uData['role_names']) ? explode(',', $uData['role_names']) : ['citizen'];
            $primaryRole = in_array('admin', $rolesList, true) ? 'admin' : (in_array('business_owner', $rolesList, true) ? 'business_owner' : 'citizen');
            $_SESSION['username']   = $uData['username'];
            $_SESSION['user_name']  = $uData['full_name'] ?: $uData['username'];
            $_SESSION['full_name']  = $uData['full_name'];
            $_SESSION['email']      = $uData['email'];
            $_SESSION['role']       = $primaryRole;
            $_SESSION['user_role']  = $primaryRole;
            $_SESSION['roles']      = $rolesList;
            $_SESSION['user_roles'] = $rolesList;
            $_SESSION['authenticated'] = true;
        } else {
            // User deleted, suspended, pending, or disabled — terminate session immediately
            \App\Support\Session::destroy();
            \App\Support\Session::start();
            flash('error', 'Your session has ended because your account is no longer active.');
            redirect('/login');
        }
    } catch (\Throwable $e) {
        // Fallback gracefully
    }
}

// =============================================================================
// 5. Route dispatch
//    web.php creates a Router instance, registers all routes, and calls
//    $router->dispatch() — which matches the current request and invokes
//    the appropriate controller action.
// =============================================================================

require_once APP_ROOT . '/routes/web.php';
