<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CategoryRepository;
use App\Repositories\BusinessRepository;
use App\Repositories\AnnouncementRepository;
use Database;

class HomeController
{
    private CategoryRepository $categoryRepo;
    private BusinessRepository $businessRepo;
    private AnnouncementRepository $announcementRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->categoryRepo = new CategoryRepository($db);
        $this->businessRepo = new BusinessRepository($db);
        $this->announcementRepo = new AnnouncementRepository($db);
    }

    public function index(): void
    {
        $categories = $this->categoryRepo->getAllActive();
        $recentBusinesses = $this->businessRepo->getApprovedPaginated(1, 6);
        $announcements = $this->announcementRepo->getPublishedLatest(3);

        view('home/index', [
            'pageTitle'        => 'GraamSetu — Connecting Villages to Local Services & Governance',
            'categories'       => $categories,
            'recentBusinesses' => $recentBusinesses['data'] ?? [],
            'announcements'    => $announcements,
        ]);
    }
}
