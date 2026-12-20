<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Repositories\AnnouncementRepository;
use Database;

/**
 * AnnouncementApiController
 *
 * Exposes published Gram Panchayat public notices and announcements.
 */
class AnnouncementApiController extends ApiController
{
    private AnnouncementRepository $annRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->annRepo = new AnnouncementRepository($db);
    }

    /**
     * GET /api/v1/announcements
     */
    public function index(): never
    {
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($_GET['per_page'] ?? 10)));

        $results = $this->annRepo->getPublishedPaginated($page, $perPage);

        $this->json([
            'items'        => $results['items'] ?? [],
            'current_page' => $results['currentPage'] ?? $page,
            'total_pages'  => $results['totalPages'] ?? 1,
            'total_items'  => $results['total'] ?? 0,
            'per_page'     => $perPage,
        ]);
    }

    /**
     * GET /api/v1/announcements/{slug}
     */
    public function show(string $slug): never
    {
        $announcement = $this->annRepo->findBySlug(trim($slug));

        if (!$announcement || ($announcement['pub_status'] ?? '') !== 'published') {
            $this->error(404, 'not_found', "Announcement '{$slug}' not found or not published.");
        }

        $this->json($announcement);
    }
}
