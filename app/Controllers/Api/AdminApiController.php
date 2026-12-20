<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Repositories\BusinessRepository;
use App\Repositories\ComplaintRepository;
use App\Repositories\UserRepository;
use Database;

/**
 * AdminApiController
 *
 * Implements administrative API operations with Dual-Gate Defense:
 * 1. API Firewall Gate: Requires valid private API key, HMAC signature, and admin:* scope.
 * 2. Session RBAC Gate: Mutations strictly require an active administrator session (is_logged_in() && has_role('admin')).
 *
 * SECURITY INVARIANT:
 * An API key alone CAN NEVER execute admin mutations without an active administrator session.
 */
class AdminApiController extends ApiController
{
    private BusinessRepository $businessRepo;
    private ComplaintRepository $complaintRepo;
    private UserRepository $userRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->businessRepo  = new BusinessRepository($db);
        $this->complaintRepo = new ComplaintRepository($db);
        $this->userRepo      = new UserRepository($db);
    }

    /**
     * GET /api/v1/admin/stats
     * Returns platform-wide statistics for administrative monitoring.
     */
    public function stats(): never
    {
        if (!is_logged_in() || !has_role('admin')) {
            $this->error(403, 'session_admin_required', 'Administrative operations require an active authenticated administrator session.');
        }

        $businessCounts  = $this->businessRepo->countByStatus();
        $complaintCounts = $this->complaintRepo->countByStatus();
        $userCounts      = $this->userRepo->countByStatus();

        $this->json([
            'businesses' => $businessCounts,
            'complaints' => $complaintCounts,
            'users'      => $userCounts,
            'server_time'=> time(),
        ]);
    }

    /**
     * POST /api/v1/admin/businesses/{id}/moderate
     * Moderate a business listing.
     * Enforces DUAL-GATE: API key with admin:moderation:write + active admin session.
     */
    public function moderateBusiness(string $id): never
    {
        // Secondary gate: Must have an active administrator session
        if (!is_logged_in() || !has_role('admin')) {
            $this->error(403, 'session_admin_required', 'Administrative operations require an active authenticated administrator session.');
        }

        $bizId = (int) $id;
        $raw   = file_get_contents('php://input');
        $data  = json_decode((string) $raw, true);

        if (!is_array($data)) {
            $data = $_POST;
        }

        $status = trim($data['status'] ?? '');
        if (!in_array($status, ['approved', 'rejected', 'suspended'], true)) {
            $this->error(422, 'validation_error', "Invalid moderation status. Must be 'approved', 'rejected', or 'suspended'.");
        }

        $adminId = current_user_id() ?? 1;
        $notes   = trim($data['notes'] ?? 'Moderated via Admin API');

        $success = $this->businessRepo->updateModerationStatus($bizId, $status, $adminId, $notes);

        if (!$success) {
            $this->error(500, 'update_failed', 'Failed to update business moderation status.');
        }

        $this->json([
            'business_id' => $bizId,
            'status'      => $status,
            'moderated_by'=> $adminId,
            'message'     => "Business moderation status updated to {$status}.",
        ]);
    }
}
