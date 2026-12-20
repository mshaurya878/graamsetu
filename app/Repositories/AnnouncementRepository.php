<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class AnnouncementRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getPublishedLatest(int $limit = 3): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS author_name
             FROM announcements a
             INNER JOIN users u ON u.id = a.created_by
             WHERE a.pub_status = 'published'
               AND (a.expires_at IS NULL OR a.expires_at > NOW())
             ORDER BY a.published_at DESC
             LIMIT {$limit}"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getPublishedPaginated(int $page = 1, int $perPage = 10): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $count = (int)$this->db->query(
            "SELECT COUNT(*) FROM announcements
             WHERE pub_status = 'published' AND (expires_at IS NULL OR expires_at > NOW())"
        )->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS author_name
             FROM announcements a
             INNER JOIN users u ON u.id = a.created_by
             WHERE a.pub_status = 'published'
               AND (a.expires_at IS NULL OR a.expires_at > NOW())
             ORDER BY a.published_at DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute();

        return [
            'data'  => $stmt->fetchAll(),
            'total' => $count,
            'pages' => (int)ceil($count / $perPage),
            'page'  => $page,
        ];
    }

    public function getAllForAdmin(int $page = 1, int $perPage = 20, string $statusFilter = ''): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = "WHERE 1=1";
        $params = [];

        if ($statusFilter !== '') {
            $where .= " AND a.pub_status = :st";
            $params[':st'] = $statusFilter;
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM announcements a {$where}");
        $countStmt->execute($params);
        $count = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS author_name
             FROM announcements a
             INNER JOIN users u ON u.id = a.created_by
             {$where}
             ORDER BY a.id DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return [
            'data'  => $stmt->fetchAll(),
            'total' => $count,
            'pages' => (int)ceil($count / $perPage),
            'page'  => $page,
        ];
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS author_name
             FROM announcements a
             INNER JOIN users u ON u.id = a.created_by
             WHERE a.slug = :slug LIMIT 1"
        );
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS author_name
             FROM announcements a
             INNER JOIN users u ON u.id = a.created_by
             WHERE a.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO announcements (title, slug, summary, content, pub_status, published_at, expires_at, created_by, created_at)
             VALUES (:title, :slug, :summary, :content, :status, :pub_at, :exp_at, :created_by, NOW())"
        );
        $publishedAt = ($data['pub_status'] ?? '') === 'published' ? date('Y-m-d H:i:s') : null;

        $stmt->execute([
            ':title'      => $data['title'],
            ':slug'       => $data['slug'],
            ':summary'    => $data['summary'] ?? null,
            ':content'    => $data['content'],
            ':status'     => $data['pub_status'] ?? 'draft',
            ':pub_at'     => $publishedAt,
            ':exp_at'     => !empty($data['expires_at']) ? $data['expires_at'] : null,
            ':created_by' => (int)$data['created_by'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status): bool
    {
        $extra = "";
        if ($status === 'published') {
            $extra = ", published_at = NOW()";
        }
        $stmt = $this->db->prepare("UPDATE announcements SET pub_status = :s {$extra}, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([':s' => $status, ':id' => $id]);
    }
}
