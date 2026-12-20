<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\BusinessRepository;
use App\Repositories\CategoryRepository;
use Database;

class BusinessController
{
    private BusinessRepository $businessRepo;
    private CategoryRepository $categoryRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->businessRepo = new BusinessRepository($db);
        $this->categoryRepo = new CategoryRepository($db);
    }

    public function publicIndex(): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $locality = trim($_GET['locality'] ?? '');
        $categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;

        $result = $this->businessRepo->getApprovedPaginated($page, 12, $locality, $categoryId);
        $categories = $this->categoryRepo->getAllActive();

        view('businesses/index', [
            'pageTitle'    => 'Local Business Directory — GraamSetu',
            'businesses'   => $result['data'],
            'pagination'   => $result,
            'categories'   => $categories,
            'locality'     => $locality,
            'selectedCat'  => $categoryId,
        ]);
    }

    public function publicShow(string $slug): void
    {
        $business = $this->businessRepo->findBySlug($slug);
        if (!$business || $business['moderation_status'] !== 'approved') {
            http_response_code(404);
            view('errors/404', ['pageTitle' => 'Business Not Found — GraamSetu']);
            return;
        }

        view('businesses/show', [
            'pageTitle' => $business['business_name'] . ' — Local Business — GraamSetu',
            'business'  => $business,
        ]);
    }
}
