<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class SiteSettingRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM site_settings ORDER BY setting_key ASC");
        return $stmt->fetchAll();
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $stmt = $this->db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = :k LIMIT 1");
        $stmt->execute([':k' => $key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string)$val : $default;
    }

    public function set(string $key, string $value, bool $isPublic = false): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO site_settings (setting_key, setting_value, is_public, updated_at)
             VALUES (:k, :v, :p, NOW())
             ON DUPLICATE KEY UPDATE setting_value = :v2, is_public = :p2, updated_at = NOW()"
        );
        return $stmt->execute([
            ':k'  => $key,
            ':v'  => $value,
            ':p'  => $isPublic ? 1 : 0,
            ':v2' => $value,
            ':p2' => $isPublic ? 1 : 0,
        ]);
    }
}
