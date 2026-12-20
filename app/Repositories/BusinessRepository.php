<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * BusinessRepository
 *
 * Handles all database operations for business listings.
 * Uses PDO with prepared statements exclusively.
 */
class BusinessRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Insert a new business listing.
     *
     * @param array $data  Expected keys: owner_user_id, category_id, business_name, slug,
     *                     description, address, locality, contact_phone, contact_email,
     *                     website, status
     * @return int  Newly inserted business ID.
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO businesses
                    (owner_user_id, category_id, business_name, slug,
                     description, address, locality, contact_phone,
                     contact_email, website, moderation_status, created_at, updated_at)
                VALUES
                    (:owner_user_id, :category_id, :business_name, :slug,
                     :description, :address, :locality, :contact_phone,
                     :contact_email, :website, :status, NOW(), NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':owner_user_id' => $data['owner_user_id'],
            ':category_id'   => $data['category_id'],
            ':business_name' => $data['business_name'],
            ':slug'          => $data['slug'],
            ':description'   => $data['description']    ?? null,
            ':address'       => $data['address']        ?? null,
            ':locality'      => $data['locality']       ?? null,
            ':contact_phone' => $data['contact_phone']  ?? null,
            ':contact_email' => $data['contact_email']  ?? null,
            ':website'       => $data['website']        ?? null,
            ':status'        => $data['status']         ?? 'pending',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Find a business by primary key.
     *
     * @param int $id
     * @return array|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, c.name AS category_name, u.full_name AS owner_name
               FROM businesses b
               LEFT JOIN categories c ON c.id = b.category_id
               LEFT JOIN users u ON u.id = b.owner_user_id
              WHERE b.id = :id
              LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Find a business by its URL slug.
     *
     * @param string $slug
     * @return array|null
     */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, c.name AS category_name, u.full_name AS owner_name
               FROM businesses b
               LEFT JOIN categories c ON c.id = b.category_id
               LEFT JOIN users u ON u.id = b.owner_user_id
              WHERE b.slug = :slug
              LIMIT 1"
        );
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Return all listings owned by a specific user.
     *
     * @param int $ownerId
     * @return array
     */
    public function findByOwnerId(int $ownerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, c.name AS category_name
               FROM businesses b
               LEFT JOIN categories c ON c.id = b.category_id
              WHERE b.owner_user_id = :owner_id
              ORDER BY b.created_at DESC"
        );
        $stmt->execute([':owner_id' => $ownerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Return a paginated list of approved businesses for the public directory.
     *
     * @param int    $page
     * @param int    $perPage
     * @param string $locality     Optional locality filter.
     * @param int    $categoryId   Optional category filter (0 = all).
     * @return array  ['data' => [...], 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getApprovedPaginated(
        int    $page,
        int    $perPage,
        string $locality   = '',
        int    $categoryId = 0
    ): array {
        $page   = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $conditions = ["b.moderation_status = 'approved'"];
        $params     = [];

        if ($locality !== '') {
            $conditions[]        = 'b.locality LIKE :locality';
            $params[':locality'] = '%' . $locality . '%';
        }

        if ($categoryId > 0) {
            $conditions[]          = 'b.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        $where = 'WHERE ' . implode(' AND ', $conditions);

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM businesses b $where"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $params[':limit']  = $perPage;
        $params[':offset'] = $offset;

        $stmt = $this->db->prepare(
            "SELECT b.*, c.name AS category_name
               FROM businesses b
               LEFT JOIN categories c ON c.id = b.category_id
               $where
              ORDER BY b.business_name ASC
              LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $type = ($key === ':limit' || $key === ':offset' || $key === ':category_id')
                ? PDO::PARAM_INT
                : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }
        $stmt->execute();

        return [
            'data'        => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Return a paginated list of all businesses for admin use.
     *
     * @param int    $page
     * @param int    $perPage
     * @param string $status  Optional status filter.
     * @return array
     */
    public function getAllPaginated(int $page, int $perPage, string $status = ''): array
    {
        $page   = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $params = [];
        $where  = '';

        if ($status !== '') {
            $where            = "WHERE b.moderation_status = :status";
            $params[':status'] = $status;
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM businesses b $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $params[':limit']  = $perPage;
        $params[':offset'] = $offset;

        $stmt = $this->db->prepare(
            "SELECT b.*, c.name AS category_name, u.full_name AS owner_name
               FROM businesses b
               LEFT JOIN categories c ON c.id = b.category_id
               LEFT JOIN users u ON u.id = b.owner_user_id
               $where
              ORDER BY b.created_at DESC
              LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $type = ($key === ':limit' || $key === ':offset') ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }
        $stmt->execute();

        return [
            'data'        => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Update owner-editable fields of a business listing.
     * Status is intentionally excluded from this method — use updateModerationStatus().
     *
     * @param int   $id
     * @param array $data  Allowed keys: business_name, slug, category_id, description,
     *                     address, locality, contact_phone, contact_email, website, status
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $allowed = [
            'business_name', 'slug', 'category_id', 'description',
            'address', 'locality', 'contact_phone', 'contact_email', 'website', 'status',
        ];

        $setParts = [];
        $params   = [':id' => $id];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $setParts[]        = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($setParts)) {
            return false;
        }

        $setParts[] = 'updated_at = NOW()';
        $setClause  = implode(', ', $setParts);

        $stmt = $this->db->prepare("UPDATE businesses SET $setClause WHERE id = :id");
        return $stmt->execute($params);
    }

    /**
     * Update the moderation status of a business listing.
     *
     * @param int         $id
     * @param string      $status           approved | rejected | pending
     * @param int|null    $reviewedBy
     * @param string|null $rejectionReason
     * @return bool
     */
    public function updateModerationStatus(
        int     $id,
        string  $status,
        ?int    $reviewedBy,
        ?string $rejectionReason
    ): bool {
        $stmt = $this->db->prepare(
            "UPDATE businesses
                SET moderation_status = :status,
                    reviewed_by      = :reviewed_by,
                    rejection_reason = :rejection_reason,
                    reviewed_at      = NOW(),
                    updated_at       = NOW()
              WHERE id = :id"
        );
        return $stmt->execute([
            ':status'           => $status,
            ':reviewed_by'      => $reviewedBy,
            ':rejection_reason' => $rejectionReason,
            ':id'               => $id,
        ]);
    }

    /**
     * Generate a unique URL-safe slug from a business name.
     *
     * Appends a numeric suffix if the slug already exists in the DB.
     *
     * @param string $name
     * @return string
     */
    public function generateSlug(string $name): string
    {
        // Basic slug: lower-case, replace spaces/special chars with hyphens
        $base = strtolower(trim($name));
        $base = preg_replace('/[^a-z0-9]+/', '-', $base);
        $base = trim($base, '-');

        $slug    = $base;
        $counter = 1;

        while (true) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM businesses WHERE slug = :slug"
            );
            $stmt->execute([':slug' => $slug]);
            if ((int) $stmt->fetchColumn() === 0) {
                break;
            }
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Return a count of businesses grouped by status.
     *
     * @return array  Associative: ['pending' => N, 'approved' => N, 'rejected' => N]
     */
    public function countByStatus(): array
    {
        $stmt = $this->db->query(
            "SELECT moderation_status, COUNT(*) AS cnt FROM businesses GROUP BY moderation_status"
        );
        $rows   = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $row) {
            $result[$row['moderation_status']] = (int) $row['cnt'];
        }
        return $result;
    }
}

