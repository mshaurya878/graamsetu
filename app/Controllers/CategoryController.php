<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CategoryRepository;
use App\Repositories\ServiceRepository;
use Database;

class CategoryController
{
    private CategoryRepository $categoryRepo;
    private ServiceRepository $serviceRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->categoryRepo = new CategoryRepository($db);
        $this->serviceRepo  = new ServiceRepository($db);
    }

    public function index(): void
    {
        $categories = $this->categoryRepo->getAllActive();

        view('services/categories', [
            'pageTitle'  => 'All Categories — GraamSetu',
            'categories' => $categories,
        ]);
    }

    public function show(string $slug): void
    {
        $category = $this->categoryRepo->findBySlug($slug);
        if (!$category) {
            http_response_code(404);
            view('errors/404', ['pageTitle' => 'Category Not Found — GraamSetu']);
            return;
        }

        $services = $this->serviceRepo->getActiveByCategory((int)$category['id']);

        view('services/category_detail', [
            'pageTitle' => $category['name'] . ' Services — GraamSetu',
            'category'  => $category,
            'services'  => $services,
        ]);
    }
}
