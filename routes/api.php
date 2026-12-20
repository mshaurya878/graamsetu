<?php

/**
 * GraamSetu — REST API Routes (Version 1)
 *
 * All routes registered here are guarded by the GraamSetu Hybrid API Firewall.
 * Rate limiting, HMAC-SHA256 signature verification, replay protection, and scope
 * authorization are enforced automatically.
 *
 * @package GraamSetu
 */

declare(strict_types=1);

use App\Controllers\Api\AdminApiController;
use App\Controllers\Api\AnnouncementApiController;
use App\Controllers\Api\BusinessApiController;
use App\Controllers\Api\ComplaintApiController;
use App\Controllers\Api\ServiceApiController;
use App\Security\ApiFirewall;
use App\Support\Router;

/**
 * Register all API v1 routes onto the application router.
 *
 * @param Router $router The application Router instance
 */
return static function (Router $router): void {
    require_once APP_ROOT . '/config/database.php';
    $db       = Database::getConnection();
    $firewall = new ApiFirewall($db);

    /**
     * Firewall Gate Middleware Closure.
     * Evaluates the request against the required scope, rate limits, and cryptographic signatures.
     * Terminates with a standardized JSON error if validation fails.
     *
     * @param string $scope e.g. 'services:read', 'complaints:write', 'admin:system:read'
     * @return array<string, mixed> The authenticated context
     */
    $firewallGate = static function (string $scope) use ($firewall): array {
        $inspection = $firewall->inspect($scope);

        if (!$inspection['authenticated']) {
            $errorCode = match ($inspection['status_code']) {
                400 => 'bad_request',
                401 => 'unauthorized',
                403 => 'forbidden',
                409 => 'conflict_replay_detected',
                429 => 'rate_limit_exceeded',
                default => 'authentication_failed',
            };

            $firewall->sendError(
                $inspection['status_code'],
                $errorCode,
                (string) $inspection['error'],
                $inspection['rate_limit']
            );
        }

        // Attach rate-limiting headers to successful responses
        if (!empty($inspection['rate_limit'])) {
            header('X-RateLimit-Limit: ' . ($inspection['rate_limit']['limit'] ?? 60));
            header('X-RateLimit-Remaining: ' . ($inspection['rate_limit']['remaining'] ?? 0));
            header('X-RateLimit-Reset: ' . ($inspection['rate_limit']['reset'] ?? 60));
        }

        return $inspection;
    };

    $ctrl = static fn (string $class): object => new $class();

    // =========================================================================
    // SCOPE 1: PUBLIC / OPEN DATA FEEDS (Rate-limited, Public Scope)
    // =========================================================================

    // Services
    $router->get('/api/v1/services', static function () use ($ctrl, $firewallGate): void {
        $firewallGate('services:read');
        $ctrl(ServiceApiController::class)->index();
    });

    $router->get('/api/v1/services/{slug}', static function (string $slug) use ($ctrl, $firewallGate): void {
        $firewallGate('services:read');
        $ctrl(ServiceApiController::class)->show($slug);
    });

    // Businesses
    $router->get('/api/v1/businesses', static function () use ($ctrl, $firewallGate): void {
        $firewallGate('businesses:read');
        $ctrl(BusinessApiController::class)->index();
    });

    $router->get('/api/v1/businesses/{slug}', static function (string $slug) use ($ctrl, $firewallGate): void {
        $firewallGate('businesses:read');
        $ctrl(BusinessApiController::class)->show($slug);
    });

    // Announcements
    $router->get('/api/v1/announcements', static function () use ($ctrl, $firewallGate): void {
        $firewallGate('announcements:read');
        $ctrl(AnnouncementApiController::class)->index();
    });

    $router->get('/api/v1/announcements/{slug}', static function (string $slug) use ($ctrl, $firewallGate): void {
        $firewallGate('announcements:read');
        $ctrl(AnnouncementApiController::class)->show($slug);
    });

    // =========================================================================
    // SCOPE 2: EXTERNAL B2B INTEGRATIONS (Private Tier, Signed, Nonce-checked)
    // =========================================================================

    // Submit Grievance (Requires private key + HMAC signature + complaints:write)
    $router->post('/api/v1/complaints', static function () use ($ctrl, $firewallGate): void {
        $firewallGate('complaints:write');
        $ctrl(ComplaintApiController::class)->create();
    });

    // Track Grievance (Requires complaints:read or public:read)
    $router->get('/api/v1/complaints/track/{ref}', static function (string $ref) use ($ctrl, $firewallGate): void {
        $firewallGate('complaints:read');
        $ctrl(ComplaintApiController::class)->track($ref);
    });

    // =========================================================================
    // SCOPE 3: INTERNAL ADMIN OPERATIONS (Dual-Gate: Firewall + Session RBAC)
    // =========================================================================

    // System Statistics (Requires private key + admin:system:read)
    $router->get('/api/v1/admin/stats', static function () use ($ctrl, $firewallGate): void {
        $firewallGate('admin:system:read');
        $ctrl(AdminApiController::class)->stats();
    });

    // Moderate Business (Requires private key + admin:moderation:write + Admin Session)
    $router->post('/api/v1/admin/businesses/{id}/moderate', static function (string $id) use ($ctrl, $firewallGate): void {
        $firewallGate('admin:moderation:write');
        $ctrl(AdminApiController::class)->moderateBusiness($id);
    });
};
