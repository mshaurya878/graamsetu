<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Repositories\AuditLogRepository;
use App\Services\AuthService;
use App\Support\Session;
use Database;

class AccountController
{
    private UserRepository $userRepo;
    private AuditLogRepository $auditRepo;
    private AuthService $authService;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->userRepo    = new UserRepository($db);
        $this->auditRepo   = new AuditLogRepository($db);
        $this->authService = new AuthService($this->userRepo, $db);
    }

    public function profile(): void
    {
        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $user = $this->userRepo->findById($userId);
        if (!$user) {
            redirect('/login');
        }

        $roles = $this->userRepo->getUserRoles($userId);

        view('account/profile', [
            'pageTitle' => 'My Account Profile — GraamSetu',
            'user'      => $user,
            'roles'     => $roles,
            'errors'    => [],
        ]);
    }

    public function updateProfile(): void
    {
        verify_csrf();

        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');

        $errors = [];
        if (strlen($fullName) < 2 || strlen($fullName) > 120) {
            $errors['full_name'] = 'Full name must be between 2 and 120 characters.';
        }

        if (!empty($errors)) {
            $user  = $this->userRepo->findById($userId);
            $roles = $this->userRepo->getUserRoles($userId);
            view('account/profile', [
                'pageTitle' => 'My Account Profile — GraamSetu',
                'user'      => array_merge($user, $_POST),
                'roles'     => $roles,
                'errors'    => $errors,
            ]);
            return;
        }

        $this->userRepo->update($userId, [
            'full_name' => $fullName,
            'phone'     => $phone ?: null,
        ]);

        $this->auditRepo->log($userId, 'profile_updated', 'user', (string)$userId);

        flash('success', 'Profile details updated successfully.');
        redirect('/account');
    }

    public function showChangePassword(): void
    {
        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        view('account/change_password', [
            'pageTitle' => 'Change Account Password — GraamSetu',
            'errors'    => [],
        ]);
    }

    public function changePassword(): void
    {
        verify_csrf();

        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($new !== $confirm) {
            view('account/change_password', [
                'pageTitle' => 'Change Account Password — GraamSetu',
                'errors'    => ['confirm_password' => 'New passwords do not match.'],
            ]);
            return;
        }

        $result = $this->authService->changePassword($userId, $current, $new);

        if (!$result['success']) {
            view('account/change_password', [
                'pageTitle' => 'Change Account Password — GraamSetu',
                'errors'    => $result['errors'],
            ]);
            return;
        }

        $this->auditRepo->log($userId, 'password_changed', 'user', (string)$userId);

        flash('success', 'Password changed successfully. Please remember your new password.');
        redirect('/account');
    }
}
