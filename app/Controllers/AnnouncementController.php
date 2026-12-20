<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AnnouncementRepository;
use Database;

class AnnouncementController
{
    private AnnouncementRepository $announcementRepo;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $db = Database::getConnection();
        $this->announcementRepo = new AnnouncementRepository($db);
    }

    public function publicIndex(): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $announcementsData = $this->announcementRepo->getPublishedPaginated($page, 10);

        view('announcements/index', [
            'pageTitle'     => 'Public Announcements — GraamSetu',
            'announcements' => $announcementsData['data'],
            'pagination'    => $announcementsData,
        ]);
    }

    public function publicShow(string $slug): void
    {
        $announcement = $this->announcementRepo->findBySlug($slug);
        if (!$announcement || $announcement['pub_status'] !== 'published') {
            http_response_code(404);
            view('errors/404', ['pageTitle' => 'Announcement Not Found — GraamSetu']);
            return;
        }

        view('announcements/show', [
            'pageTitle'    => $announcement['title'] . ' — GraamSetu Announcements',
            'announcement' => $announcement,
        ]);
    }
}
