<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Repositories\ServiceRepository;
use Database;
use PDO;

/**
 * ServiceApiController
 *
 * Exposes service catalogue endpoints over REST.
 */
class ServiceApiController extends ApiController
{
    private ServiceRepository $serviceRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->serviceRepo = new ServiceRepository($db);
    }

    /**
     * GET /api/v1/services
     * Returns paginated active services.
     */
    public function index(): never
    {
        $page       = max(1, (int) ($_GET['page'] ?? 1));
        $perPage    = min(50, max(1, (int) ($_GET['per_page'] ?? 12)));
        $categoryId = !empty($_GET['category_id']) ? (int) $_GET['category_id'] : null;

        $results = $this->serviceRepo->getAllPaginated($page, $perPage, $categoryId);

        $this->json([
            'items'        => $results['items'] ?? [],
            'current_page' => $results['currentPage'] ?? $page,
            'total_pages'  => $results['totalPages'] ?? 1,
            'total_items'  => $results['total'] ?? 0,
            'per_page'     => $perPage,
        ]);
    }

    /**
     * GET /api/v1/services/{slug}
     * Returns details of a single service by slug.
     */
    public function show(string $slug): never
    {
        $service = $this->serviceRepo->findBySlug(trim($slug));

        if (!$service || ($service['status'] ?? '') !== 'active') {
            $this->error(404, 'not_found', "Service '{$slug}' not found or inactive.");
        }

        $this->json($service);
    }
}
