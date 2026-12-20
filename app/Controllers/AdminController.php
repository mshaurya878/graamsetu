<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\BusinessRepository;
use App\Repositories\ComplaintRepository;
use App\Repositories\AnnouncementRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\SiteSettingRepository;
use Database;
use PDO;

class AdminController
{
    private PDO $db;
    private UserRepository $userRepo;
    private CategoryRepository $categoryRepo;
    private ServiceRepository $serviceRepo;
    private BusinessRepository $businessRepo;
    private ComplaintRepository $complaintRepo;
    private AnnouncementRepository $announcementRepo;
    private AuditLogRepository $auditRepo;
    private SiteSettingRepository $settingRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $this->db               = Database::getConnection();
        $this->userRepo         = new UserRepository($this->db);
        $this->categoryRepo     = new CategoryRepository($this->db);
        $this->serviceRepo      = new ServiceRepository($this->db);
        $this->businessRepo     = new BusinessRepository($this->db);
        $this->complaintRepo    = new ComplaintRepository($this->db);
        $this->announcementRepo = new AnnouncementRepository($this->db);
        $this->auditRepo        = new AuditLogRepository($this->db);
        $this->settingRepo      = new SiteSettingRepository($this->db);
    }

    private function requireAdmin(): void
    {
        if (!has_role('admin')) {
            http_response_code(403);
            view('errors/403', ['pageTitle' => 'Access Denied — GraamSetu'], 'main');
            exit;
        }
    }

    public function dashboard(): void
    {
        $this->requireAdmin();

        // 1. Real user counts
        $userStatusCounts = $this->userRepo->countByStatus();
        $totalUsers = array_sum($userStatusCounts);

        // 2. Real business counts
        $businessCounts = $this->businessRepo->countByStatus();

        // 3. Real complaint counts
        $complaintCounts = $this->complaintRepo->countByStatus();

        // 4. Recent activities
        $recentComplaints = $this->complaintRepo->getAllPaginated(1, 5)['data'] ?? [];
        $recentPendingBiz = $this->businessRepo->getAllPaginated(1, 5, 'pending')['data'] ?? [];
        $recentAuditLogs  = $this->auditRepo->getPaginated(1, 5)['data'] ?? [];
        $announcements    = $this->announcementRepo->getAllForAdmin(1, 5)['data'] ?? [];

        view('admin/dashboard', [
            'pageTitle'        => 'Administrative Command Dashboard — GraamSetu',
            'totalUsers'       => $totalUsers,
            'userCounts'       => $userStatusCounts,
            'businessCounts'   => $businessCounts,
            'complaintCounts'  => $complaintCounts,
            'recentComplaints' => $recentComplaints,
            'recentPendingBiz' => $recentPendingBiz,
            'recentAuditLogs'  => $recentAuditLogs,
            'announcements'    => $announcements,
        ], 'admin');
    }

    // ── USERS ──────────────────────────────────────────────────────────────
    public function users(): void
    {
        $this->requireAdmin();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $status = trim($_GET['status'] ?? '');

        $result = $this->userRepo->getAllPaginated($page, 20, $status);

        view('admin/users', [
            'pageTitle' => 'User Directory Management — GraamSetu Admin',
            'users'     => $result['data'],
            'pagination'=> $result,
            'status'    => $status,
        ], 'admin');
    }

    public function viewUser(int $id): void
    {
        $this->requireAdmin();
        $user = $this->userRepo->findById($id);
        if (!$user) {
            flash('error', 'User not found.');
            redirect('/admin/users');
        }

        $roles = $this->userRepo->getUserRoles($id);

        view('admin/user_detail', [
            'pageTitle' => 'User Details: ' . $user['username'] . ' — GraamSetu Admin',
            'user'      => $user,
            'roles'     => $roles,
        ], 'admin');
    }

    public function approveUser(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        if (!$this->userRepo->findById($id)) {
            flash('error', 'User not found.');
            redirect('/admin/users');
        }

        $this->userRepo->updateStatus($id, 'active');
        $this->auditRepo->log(current_user_id(), 'user_approved', 'user', (string)$id);

        flash('success', 'User registration approved and account activated.');
        redirect('/admin/users');
    }

    public function updateUserStatus(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        if (!$this->userRepo->findById($id)) {
            flash('error', 'User not found.');
            redirect('/admin/users');
        }

        $status = trim($_POST['status'] ?? '');
        if (!in_array($status, ['active', 'pending', 'suspended', 'disabled'], true)) {
            flash('error', 'Invalid account status specified.');
            redirect('/admin/users');
        }

        $currentAdminId = current_user_id();
        if ($id === $currentAdminId && $status !== 'active') {
            flash('error', 'You cannot suspend or disable your own active administrator account.');
            redirect('/admin/users');
        }

        $this->userRepo->updateStatus($id, $status);
        $this->auditRepo->log($currentAdminId, 'user_status_updated', 'user', (string)$id, ['new_status' => $status]);

        flash('success', 'User account status updated to ' . $status . '.');
        redirect('/admin/users');
    }

    public function updateUserRole(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        if (!$this->userRepo->findById($id)) {
            flash('error', 'User not found.');
            redirect('/admin/users');
        }

        $roleName = trim($_POST['role'] ?? '');
        $roleId   = $this->userRepo->getRoleIdByName($roleName);

        if (!$roleId) {
            flash('error', 'Invalid role name.');
            redirect('/admin/users');
        }

        $currentAdminId = current_user_id();

        // Self-demotion guard: prevent admin from removing their own admin role.
        if ($id === $currentAdminId && $roleName !== 'admin') {
            flash('error', 'You cannot remove administrative privileges from your own active administrator account.');
            redirect('/admin/users');
        }

        $this->userRepo->assignRole($id, $roleId, $currentAdminId);
        $this->auditRepo->log($currentAdminId, 'user_role_assigned', 'user', (string)$id, ['role' => $roleName]);

        flash('success', 'Assigned role ' . $roleName . ' to user.');
        redirect('/admin/users');
    }

    // ── CATEGORIES ─────────────────────────────────────────────────────────
    public function categories(): void
    {
        $this->requireAdmin();
        $categories = $this->categoryRepo->getAll();

        view('admin/categories', [
            'pageTitle'  => 'Category Hierarchy & Taxonomy — GraamSetu Admin',
            'categories' => $categories,
        ], 'admin');
    }

    public function createCategory(): void
    {
        $this->requireAdmin();
        verify_csrf();

        $name  = trim($_POST['name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $icon  = trim($_POST['icon_key'] ?? 'folder');
        $order = (int)($_POST['display_order'] ?? 0);

        if (strlen($name) < 2) {
            flash('error', 'Category name is required.');
            redirect('/admin/categories');
        }

        $slug = generate_slug($name);

        $catId = $this->categoryRepo->create([
            'name'          => $name,
            'slug'          => $slug,
            'description'   => $desc ?: null,
            'icon_key'      => $icon,
            'display_order' => $order,
            'status'        => 'active',
        ]);

        $this->auditRepo->log(current_user_id(), 'category_created', 'category', (string)$catId, ['name' => $name]);
        flash('success', 'Category "' . $name . '" created successfully.');
        redirect('/admin/categories');
    }

    public function updateCategory(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $name  = trim($_POST['name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $icon  = trim($_POST['icon_key'] ?? 'folder');
        $order = (int)($_POST['display_order'] ?? 0);
        $status= trim($_POST['status'] ?? 'active');

        $this->categoryRepo->update($id, [
            'name'          => $name,
            'slug'          => generate_slug($name),
            'description'   => $desc ?: null,
            'icon_key'      => $icon,
            'display_order' => $order,
            'status'        => $status,
        ]);

        $this->auditRepo->log(current_user_id(), 'category_updated', 'category', (string)$id, ['name' => $name]);
        flash('success', 'Category updated successfully.');
        redirect('/admin/categories');
    }

    public function toggleCategory(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $this->categoryRepo->toggleStatus($id);
        $this->auditRepo->log(current_user_id(), 'category_toggled', 'category', (string)$id);
        flash('success', 'Category status toggled.');
        redirect('/admin/categories');
    }

    // ── SERVICES ───────────────────────────────────────────────────────────
    public function services(): void
    {
        $this->requireAdmin();
        $page = max(1, (int)($_GET['page'] ?? 1));

        $servicesData = $this->serviceRepo->getAllForAdmin($page, 20);
        $categories   = $this->categoryRepo->getAll();

        view('admin/services', [
            'pageTitle'  => 'Public Service Directory Management — GraamSetu Admin',
            'services'   => $servicesData['data'],
            'pagination' => $servicesData,
            'categories' => $categories,
        ], 'admin');
    }

    public function createService(): void
    {
        $this->requireAdmin();
        verify_csrf();

        $catId   = (int)($_POST['category_id'] ?? 0);
        $title   = trim($_POST['title'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $contact = trim($_POST['contact_info'] ?? '');

        if ($catId <= 0 || strlen($title) < 3) {
            flash('error', 'Valid category and service title (min 3 chars) are required.');
            redirect('/admin/services');
        }

        $slug = generate_slug($title) . '-' . bin2hex(random_bytes(2));

        $sId = $this->serviceRepo->create([
            'category_id'  => $catId,
            'title'        => $title,
            'slug'         => $slug,
            'description'  => $desc ?: null,
            'contact_info' => $contact ?: null,
            'status'       => 'active',
        ]);

        $this->auditRepo->log(current_user_id(), 'service_created', 'service', (string)$sId, ['title' => $title]);
        flash('success', 'Service created successfully.');
        redirect('/admin/services');
    }

    public function updateService(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $catId   = (int)($_POST['category_id'] ?? 0);
        $title   = trim($_POST['title'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $contact = trim($_POST['contact_info'] ?? '');
        $status  = trim($_POST['status'] ?? 'active');

        $this->serviceRepo->update($id, [
            'category_id'  => $catId,
            'title'        => $title,
            'slug'         => generate_slug($title),
            'description'  => $desc ?: null,
            'contact_info' => $contact ?: null,
            'status'       => $status,
        ]);

        $this->auditRepo->log(current_user_id(), 'service_updated', 'service', (string)$id, ['title' => $title]);
        flash('success', 'Service updated successfully.');
        redirect('/admin/services');
    }

    // ── BUSINESS MODERATION ────────────────────────────────────────────────
    public function businesses(): void
    {
        $this->requireAdmin();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $status = trim($_GET['status'] ?? '');

        $result = $this->businessRepo->getAllPaginated($page, 20, $status);

        view('admin/businesses', [
            'pageTitle'  => 'Business Listing Moderation Queue — GraamSetu Admin',
            'businesses' => $result['data'],
            'pagination' => $result,
            'status'     => $status,
        ], 'admin');
    }

    public function approveBusiness(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $adminId = current_user_id();
        $this->businessRepo->updateModerationStatus($id, 'approved', $adminId, null);
        $this->auditRepo->log($adminId, 'business_approved', 'business', (string)$id);

        flash('success', 'Business listing approved and published publicly.');
        redirect('/admin/businesses');
    }

    public function rejectBusiness(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $reason = trim($_POST['rejection_reason'] ?? '');
        if ($reason === '') {
            flash('error', 'A rejection reason is required to notify the business owner.');
            redirect('/admin/businesses');
        }

        $adminId = current_user_id();
        $this->businessRepo->updateModerationStatus($id, 'rejected', $adminId, $reason);
        $this->auditRepo->log($adminId, 'business_rejected', 'business', (string)$id, ['reason' => $reason]);

        flash('success', 'Business listing rejected.');
        redirect('/admin/businesses');
    }

    public function suspendBusiness(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $adminId = current_user_id();
        $this->businessRepo->updateModerationStatus($id, 'suspended', $adminId, 'Suspended by administration.');
        $this->auditRepo->log($adminId, 'business_suspended', 'business', (string)$id);

        flash('success', 'Business listing suspended from public directory.');
        redirect('/admin/businesses');
    }

    // ── ANNOUNCEMENTS ──────────────────────────────────────────────────────
    public function announcements(): void
    {
        $this->requireAdmin();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $status = trim($_GET['status'] ?? '');

        $result = $this->announcementRepo->getAllForAdmin($page, 20, $status);

        view('admin/announcements', [
            'pageTitle'     => 'Public Announcements Management — GraamSetu Admin',
            'announcements' => $result['data'],
            'pagination'    => $result,
            'status'        => $status,
        ], 'admin');
    }

    public function showCreateAnnouncement(): void
    {
        $this->requireAdmin();

        view('admin/create_announcement', [
            'pageTitle' => 'Create Public Announcement — GraamSetu Admin',
            'errors'    => [],
            'old'       => [],
        ], 'admin');
    }

    public function processCreateAnnouncement(): void
    {
        $this->requireAdmin();
        verify_csrf();

        $title   = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $status  = trim($_POST['pub_status'] ?? 'draft');
        $expires = trim($_POST['expires_at'] ?? '');

        $errors = [];
        if (strlen($title) < 5) {
            $errors['title'] = 'Title must be at least 5 characters.';
        }
        if (strlen($content) < 20) {
            $errors['content'] = 'Content must be at least 20 characters.';
        }

        if (!empty($errors)) {
            view('admin/create_announcement', [
                'pageTitle' => 'Create Public Announcement — GraamSetu Admin',
                'errors'    => $errors,
                'old'       => $_POST,
            ], 'admin');
            return;
        }

        $slug = generate_slug($title) . '-' . bin2hex(random_bytes(3));
        $adminId = current_user_id();

        $aId = $this->announcementRepo->create([
            'title'       => $title,
            'slug'        => $slug,
            'summary'     => $summary ?: null,
            'content'     => $content,
            'pub_status'  => $status,
            'expires_at'  => $expires ?: null,
            'created_by'  => $adminId,
        ]);

        $this->auditRepo->log($adminId, 'announcement_created', 'announcement', (string)$aId, [
            'title'  => $title,
            'status' => $status,
        ]);

        flash('success', 'Announcement saved successfully.');
        redirect('/admin/announcements');
    }

    public function publishAnnouncement(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $adminId = current_user_id();
        $this->announcementRepo->updateStatus($id, 'published');
        $this->auditRepo->log($adminId, 'announcement_published', 'announcement', (string)$id);

        flash('success', 'Announcement published.');
        redirect('/admin/announcements');
    }

    public function archiveAnnouncement(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $adminId = current_user_id();
        $this->announcementRepo->updateStatus($id, 'archived');
        $this->auditRepo->log($adminId, 'announcement_archived', 'announcement', (string)$id);

        flash('success', 'Announcement archived.');
        redirect('/admin/announcements');
    }

    // ── COMPLAINTS ─────────────────────────────────────────────────────────
    public function complaints(): void
    {
        $this->requireAdmin();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $status = trim($_GET['status'] ?? '');

        $result = $this->complaintRepo->getAllPaginated($page, 20, $status);

        view('admin/complaints', [
            'pageTitle'  => 'Civic Grievances & Complaint Oversight — GraamSetu Admin',
            'complaints' => $result['data'],
            'pagination' => $result,
            'status'     => $status,
        ], 'admin');
    }

    public function viewComplaint(int $id): void
    {
        $this->requireAdmin();
        $complaint = $this->complaintRepo->findById($id);
        if (!$complaint) {
            flash('error', 'Complaint not found.');
            redirect('/admin/complaints');
        }

        // TRUE = Admin CAN view internal notes
        $updates = $this->complaintRepo->getUpdates($id, true);

        view('admin/complaint_detail', [
            'pageTitle' => 'Grievance #' . $complaint['reference_number'] . ' — GraamSetu Admin',
            'complaint' => $complaint,
            'updates'   => $updates,
        ], 'admin');
    }

    public function updateComplaint(int $id): void
    {
        $this->requireAdmin();
        verify_csrf();

        $complaint = $this->complaintRepo->findById($id);
        if (!$complaint) {
            flash('error', 'Complaint not found.');
            redirect('/admin/complaints');
        }

        $newStatus    = trim($_POST['status'] ?? '');
        $publicMsg    = trim($_POST['public_message'] ?? '');
        $internalNote = trim($_POST['internal_note'] ?? '');

        $validStatuses = ['submitted', 'under_review', 'in_progress', 'resolved', 'rejected'];
        if (!in_array($newStatus, $validStatuses, true)) {
            flash('error', 'Invalid status transition.');
            redirect('/admin/complaints/' . $id);
        }

        $adminId = current_user_id();

        // Transaction for complaint update + history log
        $this->db->beginTransaction();
        try {
            $this->complaintRepo->updateStatus($id, $newStatus, $adminId);

            $this->complaintRepo->addUpdate(
                $id,
                $adminId,
                $complaint['status'],
                $newStatus,
                $publicMsg ?: ('Status updated to ' . str_replace('_', ' ', $newStatus)),
                $internalNote ?: null
            );

            $this->auditRepo->log($adminId, 'complaint_status_changed', 'complaint', (string)$id, [
                'prev_status' => $complaint['status'],
                'new_status'  => $newStatus,
            ]);

            $this->db->commit();
            flash('success', 'Grievance status updated successfully.');
        } catch (\Exception $e) {
            $this->db->rollBack();
            log_error('Failed to update grievance status', [
                'complaint_id' => $id,
                'error'        => $e->getMessage(),
            ]);
            flash('error', 'Unable to update grievance right now. Please try again.');
        }

        redirect('/admin/complaints/' . $id);
    }

    // ── AUDIT & SECURITY ───────────────────────────────────────────────────
    public function auditLog(): void
    {
        $this->requireAdmin();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $action = trim($_GET['action'] ?? '');

        $result = $this->auditRepo->getPaginated($page, 25, $action);

        view('admin/audit_log', [
            'pageTitle' => 'System Audit Trail & Compliance Log — GraamSetu Admin',
            'logs'      => $result['data'],
            'pagination'=> $result,
            'action'    => $action,
        ], 'admin');
    }

    public function securityEvents(): void
    {
        $this->requireAdmin();
        $page = max(1, (int)($_GET['page'] ?? 1));

        $result = $this->auditRepo->getSecurityEvents($page, 25);

        view('admin/security_events', [
            'pageTitle' => 'Login & Authentication Security Events — GraamSetu Admin',
            'events'    => $result['data'],
            'pagination'=> $result,
        ], 'admin');
    }

    // ── SETTINGS ───────────────────────────────────────────────────────────
    public function settings(): void
    {
        $this->requireAdmin();
        $settings = $this->settingRepo->getAll();

        view('admin/settings', [
            'pageTitle' => 'Application Configuration & Settings — GraamSetu Admin',
            'settings'  => $settings,
        ], 'admin');
    }

    public function updateSettings(): void
    {
        $this->requireAdmin();
        verify_csrf();

        $adminId = current_user_id();

        foreach ($_POST as $key => $val) {
            if (str_starts_with($key, 'setting_')) {
                $settingKey = substr($key, 8);
                $this->settingRepo->set($settingKey, (string)$val);
            }
        }

        $this->auditRepo->log($adminId, 'settings_updated', 'settings');
        flash('success', 'Settings updated successfully.');
        redirect('/admin/settings');
    }
}
