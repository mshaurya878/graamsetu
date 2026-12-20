<?php

declare(strict_types=1);

namespace App\Controllers;

use Database;
use PDO;

class SearchController
{
    private PDO $db;

    public function __construct()
    {
        require_once APP_ROOT . '/config/database.php';
        $this->db = Database::getConnection();
    }

    public function index(): void
    {
        $query = trim($_GET['q'] ?? '');
        $type  = trim($_GET['type'] ?? 'all');
        $isJson = isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json');

        // Apply Hybrid API Firewall public policy when requested as a JSON API feed
        if ($isJson) {
            $firewall   = new \App\Security\ApiFirewall($this->db);
            $inspection = $firewall->inspect('public:read');

            if (!$inspection['authenticated']) {
                $firewall->sendError(
                    $inspection['status_code'],
                    'rate_limit_exceeded',
                    (string) $inspection['error'],
                    $inspection['rate_limit']
                );
            }

            if (!empty($inspection['rate_limit'])) {
                header('X-RateLimit-Limit: ' . ($inspection['rate_limit']['limit'] ?? 60));
                header('X-RateLimit-Remaining: ' . ($inspection['rate_limit']['remaining'] ?? 0));
                header('X-RateLimit-Reset: ' . ($inspection['rate_limit']['reset'] ?? 60));
            }
        }

        if ($query === '' || strlen($query) < 2) {
            if ($isJson) {
                header('Content-Type: application/json; charset=UTF-8');
                header('X-Content-Type-Options: nosniff');
                echo json_encode(['results' => [], 'query' => $query, 'total' => 0]);
                return;
            }
            view('home/search', [
                'pageTitle' => 'Search — GraamSetu',
                'query'     => $query,
                'services'  => [],
                'businesses'=> [],
                'announcements' => [],
                'total'     => 0,
            ]);
            return;
        }

        $term = '%' . $query . '%';

        // 1. Search Services
        $servicesStmt = $this->db->prepare(
            "SELECT s.*, c.name AS category_name, c.slug AS category_slug
             FROM services s
             INNER JOIN categories c ON c.id = s.category_id
             WHERE s.status = 'active'
               AND (s.title LIKE :t1 OR s.description LIKE :t2 OR c.name LIKE :t3)
             LIMIT 10"
        );
        $servicesStmt->execute([':t1' => $term, ':t2' => $term, ':t3' => $term]);
        $services = $servicesStmt->fetchAll();

        // 2. Search Approved Businesses
        $bizStmt = $this->db->prepare(
            "SELECT b.*, c.name AS category_name
             FROM businesses b
             INNER JOIN categories c ON c.id = b.category_id
             WHERE b.moderation_status = 'approved'
               AND (b.business_name LIKE :t1 OR b.description LIKE :t2 OR b.locality LIKE :t3)
             LIMIT 10"
        );
        $bizStmt->execute([':t1' => $term, ':t2' => $term, ':t3' => $term]);
        $businesses = $bizStmt->fetchAll();

        // 3. Search Published Announcements
        $annStmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS author_name
             FROM announcements a
             INNER JOIN users u ON u.id = a.created_by
             WHERE a.pub_status = 'published'
               AND (a.title LIKE :t1 OR a.summary LIKE :t2 OR a.content LIKE :t3)
             LIMIT 10"
        );
        $annStmt->execute([':t1' => $term, ':t2' => $term, ':t3' => $term]);
        $announcements = $annStmt->fetchAll();

        $totalCount = count($services) + count($businesses) + count($announcements);

        if ($isJson) {
            header('Content-Type: application/json; charset=UTF-8');
            $results = [];
            foreach ($services as $s) {
                $results[] = [
                    'type'  => 'Service',
                    'title' => $s['title'],
                    'meta'  => $s['category_name'],
                    'url'   => url('services/' . $s['slug']),
                ];
            }
            foreach ($businesses as $b) {
                $results[] = [
                    'type'  => 'Business',
                    'title' => $b['business_name'],
                    'meta'  => ($b['locality'] ?? '') . ' · ' . $b['category_name'],
                    'url'   => url('businesses/' . $b['slug']),
                ];
            }
            foreach ($announcements as $a) {
                $results[] = [
                    'type'  => 'Announcement',
                    'title' => $a['title'],
                    'meta'  => $a['published_at'],
                    'url'   => url('announcements/' . $a['slug']),
                ];
            }
            echo json_encode(['results' => $results, 'query' => $query, 'total' => $totalCount]);
            return;
        }

        view('home/search', [
            'pageTitle'     => 'Search Results for "' . htmlspecialchars($query, ENT_QUOTES, 'UTF-8') . '" — GraamSetu',
            'query'         => $query,
            'services'      => $services,
            'businesses'    => $businesses,
            'announcements' => $announcements,
            'total'         => $totalCount,
        ]);
    }
}
