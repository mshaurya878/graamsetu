<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Repositories\ComplaintRepository;
use App\Repositories\UserRepository;
use Database;

/**
 * ComplaintApiController
 *
 * External application integration endpoint for submitting and tracking civic grievances.
 */
class ComplaintApiController extends ApiController
{
    private ComplaintRepository $complaintRepo;
    private UserRepository $userRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->complaintRepo = new ComplaintRepository($db);
        $this->userRepo      = new UserRepository($db);
    }

    /**
     * POST /api/v1/complaints
     * Submit a grievance via external integration (Requires complaints:write scope).
     */
    public function create(): never
    {
        $raw = file_get_contents('php://input');
        $data = json_decode((string) $raw, true);

        if (!is_array($data)) {
            $data = $_POST;
        }

        $subject       = trim($data['subject'] ?? '');
        $description   = trim($data['description'] ?? '');
        $complaintType = trim($data['complaint_type'] ?? 'general');
        $location      = trim($data['location'] ?? '');
        $priority      = in_array($data['priority'] ?? '', ['low', 'medium', 'high', 'urgent'], true)
            ? $data['priority']
            : 'medium';

        $submittedBy = current_user_id();
        if ($submittedBy === null) {
            if (!empty($data['submitted_by'])) {
                $candidate = $this->userRepo->findById((int) $data['submitted_by']);
                if (!$candidate || ($candidate['status'] ?? '') !== 'active') {
                    $this->error(422, 'validation_error', 'Provided submitted_by user does not exist or is not active.');
                }
                $submittedBy = (int) $candidate['id'];
            } else {
                $submittedBy = 1; // Verified integration service fallback
            }
        }

        if (strlen($subject) < 5) {
            $this->error(422, 'validation_error', 'Subject is required and must be at least 5 characters.');
        }

        if (strlen($description) < 10) {
            $this->error(422, 'validation_error', 'Description is required and must be at least 10 characters.');
        }

        $refNumber = $this->complaintRepo->generateReferenceNumber();

        $complaintId = $this->complaintRepo->create([
            'reference_number' => $refNumber,
            'submitted_by'     => $submittedBy,
            'complaint_type'   => $complaintType,
            'subject'          => $subject,
            'description'      => $description,
            'location'         => $location,
            'priority'         => $priority,
        ]);

        $this->json([
            'id'               => $complaintId,
            'reference_number' => $refNumber,
            'status'           => 'submitted',
            'message'          => 'Grievance submitted successfully.',
        ], 201);
    }

    /**
     * GET /api/v1/complaints/track/{ref}
     * Track status of a grievance (Requires complaints:read or public:read scope).
     */
    public function track(string $ref): never
    {
        $complaint = $this->complaintRepo->findByReference(trim($ref));

        if (!$complaint) {
            $this->error(404, 'not_found', "No grievance found with reference '{$ref}'.");
        }

        // Public/external tracking only includes non-internal status updates
        $updates = $this->complaintRepo->getUpdates((int) $complaint['id'], false);

        $this->json([
            'reference_number' => $complaint['reference_number'],
            'subject'          => $complaint['subject'],
            'complaint_type'   => $complaint['complaint_type'],
            'status'           => $complaint['status'],
            'created_at'       => $complaint['created_at'],
            'updated_at'       => $complaint['updated_at'],
            'updates'          => $updates,
        ]);
    }
}
