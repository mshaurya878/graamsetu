<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\BusinessRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\AuditLogRepository;
use App\Support\Session;
use Database;

class BusinessOwnerController
{
    private BusinessRepository $businessRepo;
    private CategoryRepository $categoryRepo;
    private AuditLogRepository $auditRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->businessRepo = new BusinessRepository($db);
        $this->categoryRepo = new CategoryRepository($db);
        $this->auditRepo    = new AuditLogRepository($db);
    }

    public function dashboard(): void
    {
        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $myListings = $this->businessRepo->findByOwnerId($userId);

        $statusCounts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'suspended' => 0];
        foreach ($myListings as $b) {
            $status = $b['moderation_status'] ?? 'pending';
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            }
        }

        view('businesses/owner_dashboard', [
            'pageTitle'    => 'Business Owner Dashboard — GraamSetu',
            'listings'     => $myListings,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function myListings(): void
    {
        $this->dashboard();
    }

    public function showCreate(): void
    {
        $categories = $this->categoryRepo->getAllActive();

        view('businesses/create', [
            'pageTitle'  => 'Register New Business Listing — GraamSetu',
            'categories' => $categories,
            'errors'     => [],
            'old'        => [],
        ]);
    }

    public function processCreate(): void
    {
        verify_csrf();

        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $name        = trim($_POST['business_name'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $address     = trim($_POST['address'] ?? '');
        $locality    = trim($_POST['locality'] ?? '');
        $phone       = trim($_POST['contact_phone'] ?? '');
        $email       = trim($_POST['contact_email'] ?? '');
        $website     = trim($_POST['website'] ?? '');

        $errors = [];
        if (strlen($name) < 2 || strlen($name) > 150) {
            $errors['business_name'] = 'Business name must be between 2 and 150 characters.';
        }
        if ($categoryId <= 0 || !$this->categoryRepo->findById($categoryId)) {
            $errors['category_id'] = 'Please select a valid service category.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['contact_email'] = 'Please enter a valid contact email.';
        }

        if (!empty($errors)) {
            $categories = $this->categoryRepo->getAllActive();
            view('businesses/create', [
                'pageTitle'  => 'Register New Business Listing — GraamSetu',
                'categories' => $categories,
                'errors'     => $errors,
                'old'        => $_POST,
            ]);
            return;
        }

        $slug = $this->businessRepo->generateSlug($name);

        $newId = $this->businessRepo->create([
            'owner_user_id' => $userId,
            'category_id'   => $categoryId,
            'business_name' => $name,
            'slug'          => $slug,
            'description'   => $description ?: null,
            'address'       => $address ?: null,
            'locality'      => $locality ?: null,
            'contact_phone' => $phone ?: null,
            'contact_email' => $email ?: null,
            'website'       => $website ?: null,
        ]);

        $this->auditRepo->log($userId, 'business_created', 'business', (string)$newId, [
            'name' => $name,
            'slug' => $slug,
        ]);

        flash('success', 'Your business listing was submitted successfully and is pending review.');
        redirect('/owner/dashboard');
    }

    public function showEdit(int $id): void
    {
        $userId = current_user_id();
        $business = $this->businessRepo->findById($id);

        if (!$business || ((int)$business['owner_user_id'] !== $userId && !has_role('admin'))) {
            http_response_code(403);
            view('errors/403', ['pageTitle' => 'Access Denied — GraamSetu']);
            return;
        }

        $categories = $this->categoryRepo->getAllActive();

        view('businesses/edit', [
            'pageTitle'  => 'Edit ' . $business['business_name'] . ' — GraamSetu',
            'business'   => $business,
            'categories' => $categories,
            'errors'     => [],
        ]);
    }

    public function processEdit(int $id): void
    {
        verify_csrf();

        $userId = current_user_id();
        $business = $this->businessRepo->findById($id);

        if (!$business || ((int)$business['owner_user_id'] !== $userId && !has_role('admin'))) {
            http_response_code(403);
            view('errors/403', ['pageTitle' => 'Access Denied — GraamSetu']);
            return;
        }

        $name        = trim($_POST['business_name'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $address     = trim($_POST['address'] ?? '');
        $locality    = trim($_POST['locality'] ?? '');
        $phone       = trim($_POST['contact_phone'] ?? '');
        $email       = trim($_POST['contact_email'] ?? '');
        $website     = trim($_POST['website'] ?? '');

        $errors = [];
        if (strlen($name) < 2 || strlen($name) > 150) {
            $errors['business_name'] = 'Business name must be between 2 and 150 characters.';
        }
        if ($categoryId <= 0 || !$this->categoryRepo->findById($categoryId)) {
            $errors['category_id'] = 'Please select a valid service category.';
        }

        if (!empty($errors)) {
            $categories = $this->categoryRepo->getAllActive();
            view('businesses/edit', [
                'pageTitle'  => 'Edit Business — GraamSetu',
                'business'   => array_merge($business, $_POST),
                'categories' => $categories,
                'errors'     => $errors,
            ]);
            return;
        }

        $this->businessRepo->update($id, [
            'category_id'   => $categoryId,
            'business_name' => $name,
            'description'   => $description ?: null,
            'address'       => $address ?: null,
            'locality'      => $locality ?: null,
            'contact_phone' => $phone ?: null,
            'contact_email' => $email ?: null,
            'website'       => $website ?: null,
        ]);

        $this->auditRepo->log($userId, 'business_updated', 'business', (string)$id, ['name' => $name]);

        flash('success', 'Business listing updated successfully.');
        redirect('/owner/dashboard');
    }
}
