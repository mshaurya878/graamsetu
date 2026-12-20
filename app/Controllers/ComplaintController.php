<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ComplaintRepository;
use App\Repositories\AuditLogRepository;
use Database;

class ComplaintController
{
    private ComplaintRepository $complaintRepo;
    private AuditLogRepository $auditRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->complaintRepo = new ComplaintRepository($db);
        $this->auditRepo     = new AuditLogRepository($db);
    }

    public function showSubmit(): void
    {
        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        view('complaints/submit', [
            'pageTitle' => 'Submit a Civic Grievance / Report — GraamSetu',
            'errors'    => [],
            'old'       => [],
        ]);
    }

    public function processSubmit(): void
    {
        verify_csrf();

        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $type        = trim($_POST['complaint_type'] ?? '');
        $subject     = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location    = trim($_POST['location'] ?? '');
        $priority    = trim($_POST['priority'] ?? 'medium');

        $errors = [];
        $validTypes = ['Infrastructure', 'Water Supply', 'Electricity', 'Sanitation', 'Roads & Transport', 'Healthcare', 'Education', 'Public Safety', 'Other'];
        if (!in_array($type, $validTypes, true)) {
            $errors['complaint_type'] = 'Please select a valid grievance category.';
        }
        if (strlen($subject) < 5 || strlen($subject) > 200) {
            $errors['subject'] = 'Subject must be between 5 and 200 characters.';
        }
        if (strlen($description) < 20 || strlen($description) > 5000) {
            $errors['description'] = 'Please provide sufficient description (between 20 and 5000 characters).';
        }
        if (!in_array($priority, ['low', 'medium', 'high', 'urgent'], true)) {
            $priority = 'medium';
        }

        if (!empty($errors)) {
            view('complaints/submit', [
                'pageTitle' => 'Submit a Civic Grievance — GraamSetu',
                'errors'    => $errors,
                'old'       => $_POST,
            ]);
            return;
        }

        $reference = $this->complaintRepo->generateReferenceNumber();

        $complaintId = $this->complaintRepo->create([
            'reference_number' => $reference,
            'submitted_by'     => $userId,
            'complaint_type'   => $type,
            'subject'          => $subject,
            'description'      => $description,
            'location'         => $location ?: null,
            'priority'         => $priority,
        ]);

        // Add initial system update
        $this->complaintRepo->addUpdate(
            $complaintId,
            $userId,
            null,
            'submitted',
            'Your grievance has been registered and assigned reference number ' . $reference . '. It is awaiting administrative review.',
            'Initial citizen submission.'
        );

        $this->auditRepo->log($userId, 'complaint_submitted', 'complaint', (string)$complaintId, [
            'reference' => $reference,
            'type'      => $type,
        ]);

        flash('success', 'Grievance submitted successfully. Your tracking reference is ' . $reference . '.');
        redirect('/complaints/track/' . $reference);
    }

    public function trackIndex(): void
    {
        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $myComplaints = $this->complaintRepo->findByUserId($userId);

        view('complaints/track_list', [
            'pageTitle'  => 'My Grievances & Status Tracking — GraamSetu',
            'complaints' => $myComplaints,
        ]);
    }

    public function track(string $reference): void
    {
        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $complaint = $this->complaintRepo->findByReference($reference);
        if (!$complaint) {
            http_response_code(404);
            view('errors/404', ['pageTitle' => 'Grievance Record Not Found — GraamSetu']);
            return;
        }

        // Ownership enforcement: citizen can ONLY track their own complaint (unless admin)
        if ((int)$complaint['submitted_by'] !== $userId && !has_role('admin')) {
            http_response_code(403);
            view('errors/403', ['pageTitle' => 'Access Denied — GraamSetu']);
            return;
        }

        // Fetch updates: FALSE = do NOT include internal administrator notes
        $updates = $this->complaintRepo->getUpdates((int)$complaint['id'], false);

        view('complaints/track', [
            'pageTitle' => 'Track Grievance #' . $reference . ' — GraamSetu',
            'complaint' => $complaint,
            'updates'   => $updates,
        ]);
    }
}
