<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AuditLogRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\CategoryRepository;
use Database;

class ServiceController
{
    private ServiceRepository $serviceRepo;
    private CategoryRepository $categoryRepo;
    private AuditLogRepository $auditRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->serviceRepo  = new ServiceRepository($db);
        $this->categoryRepo = new CategoryRepository($db);
        $this->auditRepo    = new AuditLogRepository($db);
    }

    public function index(): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $catId = isset($_GET['category']) ? (int)$_GET['category'] : null;

        $servicesData = $this->serviceRepo->getAllPaginated($page, 12, $catId);
        $categories   = $this->categoryRepo->getAllActive();

        view('services/index', [
            'pageTitle'    => 'Public Services Directory — GraamSetu',
            'services'     => $servicesData['data'],
            'pagination'   => $servicesData,
            'categories'   => $categories,
            'selectedCat'  => $catId,
        ]);
    }

    public function show(string $slug): void
    {
        $service = $this->serviceRepo->findBySlug(trim($slug));
        if (!$service || ($service['status'] ?? '') !== 'active') {
            http_response_code(404);
            view('errors/404', ['pageTitle' => 'Service Not Found — GraamSetu']);
            return;
        }

        $serviceId = (int) $service['id'];
        $userId    = current_user_id();

        $verifiedNeed = null;
        if ($userId !== null && isset($_SESSION['verified_service_need'][$serviceId])) {
            $entry = $_SESSION['verified_service_need'][$serviceId];
            if ((int) ($entry['user_id'] ?? 0) === $userId && (time() - (int) ($entry['verified_at'] ?? 0)) <= 1800) {
                $verifiedNeed = $entry;
            } else {
                unset($_SESSION['verified_service_need'][$serviceId]);
            }
        }

        $confirmedRequest = null;
        if ($userId !== null && isset($_SESSION['confirmed_service_request'][$serviceId])) {
            $receipt = $_SESSION['confirmed_service_request'][$serviceId];
            if ((int) ($receipt['user_id'] ?? 0) === $userId) {
                $confirmedRequest = $receipt;
            }
        }

        view('services/show', [
            'pageTitle'        => $service['title'] . ' — GraamSetu',
            'service'          => $service,
            'verifiedNeed'     => $verifiedNeed,
            'confirmedRequest' => $confirmedRequest,
            'errors'           => [],
            'old'              => [],
        ]);
    }

    public function verifyNeed(string $slug): void
    {
        verify_csrf();

        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $service = $this->serviceRepo->findBySlug(trim($slug));
        if (!$service || ($service['status'] ?? '') !== 'active') {
            http_response_code(404);
            view('errors/404', ['pageTitle' => 'Service Not Found — GraamSetu']);
            return;
        }

        $confirmNeed = ($_POST['confirm_need'] ?? '') === '1';
        $reason      = sanitize_string((string) ($_POST['need_reason'] ?? ''));

        $errors = [];
        if (!$confirmNeed) {
            $errors['confirm_need'] = 'Please check the box confirming that you genuinely need this service.';
        }
        if (strlen($reason) < 10 || strlen($reason) > 500) {
            $errors['need_reason'] = 'Please describe why you need this service (10 to 500 characters).';
        }

        if (!empty($errors)) {
            view('services/show', [
                'pageTitle'        => $service['title'] . ' — GraamSetu',
                'service'          => $service,
                'verifiedNeed'     => null,
                'confirmedRequest' => null,
                'errors'           => $errors,
                'old'              => ['confirm_need' => $confirmNeed ? '1' : '', 'need_reason' => $reason],
            ]);
            return;
        }

        $serviceId = (int) $service['id'];
        unset($_SESSION['confirmed_service_request'][$serviceId]);
        $_SESSION['verified_service_need'][$serviceId] = [
            'user_id'     => $userId,
            'reason'      => $reason,
            'verified_at' => time(),
        ];

        $this->auditRepo->log($userId, 'service_need_verified', 'service', (string) $serviceId, [
            'slug'   => $service['slug'],
            'reason' => $reason,
        ]);

        flash('success', 'Your need for this service is verified. Click the Confirmation button below to finalize your request.');
        redirect('/services/' . urlencode($service['slug']));
    }

    public function confirmRequest(string $slug): void
    {
        verify_csrf();

        $userId = current_user_id();
        if (!$userId) {
            redirect('/login');
        }

        $service = $this->serviceRepo->findBySlug(trim($slug));
        if (!$service || ($service['status'] ?? '') !== 'active') {
            http_response_code(404);
            view('errors/404', ['pageTitle' => 'Service Not Found — GraamSetu']);
            return;
        }

        $serviceId = (int) $service['id'];
        $verified  = $_SESSION['verified_service_need'][$serviceId] ?? null;

        if (!$verified
            || (int) ($verified['user_id'] ?? 0) !== $userId
            || (time() - (int) ($verified['verified_at'] ?? 0)) > 1800
        ) {
            unset($_SESSION['verified_service_need'][$serviceId]);
            flash('error', 'Please complete the need verification step before confirming this service.');
            redirect('/services/' . urlencode($service['slug']));
        }

        $reference = generate_reference_number();

        $this->auditRepo->log($userId, 'service_request_confirmed', 'service', (string) $serviceId, [
            'reference'     => $reference,
            'service_title' => $service['title'],
            'reason'        => $verified['reason'],
        ]);

        unset($_SESSION['verified_service_need'][$serviceId]);
        $_SESSION['confirmed_service_request'][$serviceId] = [
            'user_id'      => $userId,
            'reference'    => $reference,
            'reason'       => $verified['reason'],
            'confirmed_at' => date('Y-m-d H:i:s'),
        ];

        flash('success', 'Service request confirmed! Reference number: ' . $reference);
        redirect('/services/' . urlencode($service['slug']));
    }
}
