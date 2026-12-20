<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Repositories\BusinessRepository;
use Database;

/**
 * BusinessApiController
 *
 * Exposes approved local rural business listings over REST.
 */
class BusinessApiController extends ApiController
{
    private BusinessRepository $businessRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->businessRepo = new BusinessRepository($db);
    }

    /**
     * GET /api/v1/businesses
     */
    public function index(): never
    {
        $page       = max(1, (int) ($_GET['page'] ?? 1));
        $perPage    = min(50, max(1, (int) ($_GET['per_page'] ?? 12)));
        $locality   = trim((string) ($_GET['locality'] ?? ''));
        $categoryId = (int) ($_GET['category_id'] ?? 0);

        $results = $this->businessRepo->getApprovedPaginated($page, $perPage, $locality, $categoryId);

        $this->json([
            'items'        => $results['data'] ?? [],
            'current_page' => $results['page'] ?? $page,
            'total_pages'  => $results['total_pages'] ?? 1,
            'total_items'  => $results['total'] ?? 0,
            'per_page'     => $perPage,
        ]);
    }

    /**
     * GET /api/v1/businesses/{slug}
     */
    public function show(string $slug): never
    {
        $business = $this->businessRepo->findBySlug(trim($slug));

        if (!$business || ($business['moderation_status'] ?? '') !== 'approved') {
            $this->error(404, 'not_found', "Business listing '{$slug}' not found or not approved.");
        }

        $this->json($business);
    }
}
