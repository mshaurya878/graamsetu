<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class AuditLogRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function log(?int $actorUserId, string $action, ?string $resourceType = null, ?string $resourceId = null, array $metadata = []): int
    {
        // Sanitize metadata - strip any sensitive keys
        $sanitized = $this->sanitizeMetadata($metadata);

        $stmt = $this->db->prepare(
            "INSERT INTO audit_logs (actor_user_id, action, resource_type, resource_id, metadata, request_id, created_at)
             VALUES (:actor, :action, :res_type, :res_id, :meta, :req_id, NOW())"
        );
        $requestId = $_SERVER['REQUEST_ID'] ?? bin2hex(random_bytes(8));

        $stmt->execute([
            ':actor'    => $actorUserId,
            ':action'   => $action,
            ':res_type' => $resourceType,
            ':res_id'   => $resourceId,
            ':meta'     => json_encode($sanitized, JSON_UNESCAPED_SLASHES),
            ':req_id'   => $requestId,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function getPaginated(int $page = 1, int $perPage = 25, string $actionFilter = ''): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $where = "WHERE 1=1";
        $params = [];

        if ($actionFilter !== '') {
            $where .= " AND a.action LIKE :act";
            $params[':act'] = '%' . $actionFilter . '%';
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM audit_logs a {$where}");
        $countStmt->execute($params);
        $count = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT a.*, u.username AS actor_username, u.full_name AS actor_name
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_user_id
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

    public function getSecurityEvents(int $page = 1, int $perPage = 25): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $count = (int)$this->db->query("SELECT COUNT(*) FROM login_security_events")->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT lse.*, u.full_name
             FROM login_security_events lse
             LEFT JOIN users u ON u.id = lse.user_id
             ORDER BY lse.id DESC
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

    private function sanitizeMetadata(array $data): array
    {
        $sensitiveKeys = ['password', 'password_hash', 'current_password', 'new_password', 'token', 'csrf_token', '_csrf_token', 'secret'];
        $clean = [];
        foreach ($data as $k => $v) {
            if (in_array(strtolower((string)$k), $sensitiveKeys, true)) {
                $clean[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $clean[$k] = $this->sanitizeMetadata($v);
            } else {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }
}
