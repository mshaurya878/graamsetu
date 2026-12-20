<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class ServiceRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getActiveByCategory(int $categoryId): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, c.name AS category_name, c.slug AS category_slug
             FROM services s
             INNER JOIN categories c ON c.id = s.category_id
             WHERE s.category_id = :cat_id AND s.status = 'active'
             ORDER BY s.title ASC"
        );
        $stmt->execute([':cat_id' => $categoryId]);
        return $stmt->fetchAll();
    }

    public function getAllPaginated(int $page = 1, int $perPage = 12, ?int $categoryId = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = "WHERE s.status = 'active'";
        $params = [];

        if ($categoryId !== null) {
            $where .= " AND s.category_id = :cat_id";
            $params[':cat_id'] = $categoryId;
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM services s {$where}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT s.*, c.name AS category_name, c.slug AS category_slug, c.icon_key
                FROM services s
                INNER JOIN categories c ON c.id = s.category_id
                {$where}
                ORDER BY s.title ASC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [
            'data'  => $stmt->fetchAll(),
            'total' => $total,
            'pages' => (int)ceil($total / $perPage),
            'page'  => $page,
        ];
    }

    public function getAllForAdmin(int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $count = (int)$this->db->query("SELECT COUNT(*) FROM services")->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT s.*, c.name AS category_name
             FROM services s
             INNER JOIN categories c ON c.id = s.category_id
             ORDER BY s.id DESC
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

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, c.name AS category_name, c.slug AS category_slug
             FROM services s
             INNER JOIN categories c ON c.id = s.category_id
             WHERE s.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, c.name AS category_name, c.slug AS category_slug, c.icon_key
             FROM services s
             INNER JOIN categories c ON c.id = s.category_id
             WHERE s.slug = :slug AND s.status = 'active' LIMIT 1"
        );
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO services (category_id, title, slug, description, contact_info, status, created_at)
             VALUES (:cat_id, :title, :slug, :desc, :contact, :status, NOW())"
        );
        $stmt->execute([
            ':cat_id'  => (int)$data['category_id'],
            ':title'   => $data['title'],
            ':slug'    => $data['slug'],
            ':desc'    => $data['description'] ?? null,
            ':contact' => $data['contact_info'] ?? null,
            ':status'  => $data['status'] ?? 'active',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE services
             SET category_id = :cat_id, title = :title, slug = :slug, description = :desc, contact_info = :contact, status = :status, updated_at = NOW()
             WHERE id = :id"
        );
        return $stmt->execute([
            ':id'      => $id,
            ':cat_id'  => (int)$data['category_id'],
            ':title'   => $data['title'],
            ':slug'    => $data['slug'],
            ':desc'    => $data['description'] ?? null,
            ':contact' => $data['contact_info'] ?? null,
            ':status'  => $data['status'] ?? 'active',
        ]);
    }
}
