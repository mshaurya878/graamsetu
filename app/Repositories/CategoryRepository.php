<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class CategoryRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAllActive(): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, COUNT(s.id) AS service_count
             FROM categories c
             LEFT JOIN services s ON s.category_id = c.id AND s.status = 'active'
             WHERE c.status = 'active'
             GROUP BY c.id
             ORDER BY c.display_order ASC, c.name ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAll(): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, COUNT(s.id) AS service_count
             FROM categories c
             LEFT JOIN services s ON s.category_id = c.id
             GROUP BY c.id
             ORDER BY c.display_order ASC, c.name ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE slug = :slug LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO categories (name, slug, description, icon_key, display_order, status, created_at)
             VALUES (:name, :slug, :desc, :icon, :order, :status, NOW())"
        );
        $stmt->execute([
            ':name'   => $data['name'],
            ':slug'   => $data['slug'],
            ':desc'   => $data['description'] ?? null,
            ':icon'   => $data['icon_key'] ?? 'folder',
            ':order'  => (int)($data['display_order'] ?? 0),
            ':status' => $data['status'] ?? 'active',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE categories 
             SET name = :name, slug = :slug, description = :desc, icon_key = :icon, display_order = :order, status = :status, updated_at = NOW()
             WHERE id = :id"
        );
        return $stmt->execute([
            ':id'     => $id,
            ':name'   => $data['name'],
            ':slug'   => $data['slug'],
            ':desc'   => $data['description'] ?? null,
            ':icon'   => $data['icon_key'] ?? 'folder',
            ':order'  => (int)($data['display_order'] ?? 0),
            ':status' => $data['status'] ?? 'active',
        ]);
    }

    public function toggleStatus(int $id): bool
    {
        $cat = $this->findById($id);
        if (!$cat) return false;
        $newStatus = $cat['status'] === 'active' ? 'inactive' : 'active';
        $stmt = $this->db->prepare("UPDATE categories SET status = :s, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([':s' => $newStatus, ':id' => $id]);
    }
}
