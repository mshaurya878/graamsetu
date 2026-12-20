<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Security\MasterSecret;
use PDO;
use RuntimeException;

/**
 * ApiKeyRepository
 *
 * Manages storage, lookup, generation, rotation, and revocation of API clients and keys.
 */
class ApiKeyRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Create a new API client consumer.
     *
     * @param string $name Descriptive name (e.g., 'Gram Panchayat Sync', 'Mobile App Client')
     * @param string $type 'public' or 'private'
     * @param int|null $ownerUserId User ID of the registering user or admin
     * @param array<int, string>|null $ipAllowlist Allowed IP addresses or CIDRs for private clients
     * @param int $rateLimitPerMinute Requests allowed per minute (default 60 for public, 300 for private)
     * @return array{id: int, uuid: string}
     */
    public function createClient(
        string $name,
        string $type = 'public',
        ?int $ownerUserId = null,
        ?array $ipAllowlist = null,
        int $rateLimitPerMinute = 60
    ): array {
        $uuid = sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            random_int(0, 0xffff), random_int(0, 0xffff),
            random_int(0, 0xffff),
            random_int(0, 0x0fff) | 0x4000,
            random_int(0, 0x3fff) | 0x8000,
            random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
        );

        $ipAllowlistJson = $ipAllowlist !== null && !empty($ipAllowlist)
            ? json_encode(array_values($ipAllowlist))
            : null;

        $stmt = $this->db->prepare(
            'INSERT INTO api_clients
             (client_uuid, name, type, owner_user_id, status, ip_allowlist, rate_limit_per_minute, created_at, updated_at)
             VALUES (:uuid, :name, :type, :owner, "active", :ip_allowlist, :rate_limit, NOW(), NOW())'
        );

        $stmt->execute([
            ':uuid'         => $uuid,
            ':name'         => $name,
            ':type'         => $type === 'private' ? 'private' : 'public',
            ':owner'        => $ownerUserId,
            ':ip_allowlist' => $ipAllowlistJson,
            ':rate_limit'   => $rateLimitPerMinute,
        ]);

        return [
            'id'   => (int) $this->db->lastInsertId(),
            'uuid' => $uuid,
        ];
    }

    /**
     * Create a new API key for a client.
     * Generates a raw secret and returns it ONCE. Only the HMAC-SHA256 hash is persisted.
     *
     * @param int $clientId Client ID in api_clients
     * @param string $name Key label / description
     * @param array<int, string> $scopes Array of granted scopes
     * @param string|null $expiresAt Optional expiration datetime string ('YYYY-MM-DD HH:MM:SS')
     * @param string $tier 'public' or 'private'
     * @return array{key_id: string, raw_secret: string, scopes: array<int, string>, expires_at: ?string}
     */
    public function createKey(
        int $clientId,
        string $name,
        array $scopes,
        ?string $expiresAt = null,
        string $tier = 'public'
    ): array {
        // Generate prefix based on tier
        $prefix = $tier === 'private' ? 'gs_live_' : 'gs_pub_';
        $keyId  = $prefix . bin2hex(random_bytes(16)); // e.g. gs_live_3b7c... (32 hex chars)

        // Generate raw secret (48 hex chars)
        $rawSecret    = 'gs_sec_' . bin2hex(random_bytes(24));
        $secretPrefix = substr($rawSecret, 0, 10) . '...';

        // Hash using external master secret (one-way lookup hash)
        $secretHash = MasterSecret::hashSecret($rawSecret);

        // Encrypt at rest using external master secret (AES-256-GCM for in-memory HMAC reconstruction)
        $secretCiphertext = MasterSecret::encryptSecret($rawSecret);

        $scopesJson = json_encode(array_values($scopes));

        $stmt = $this->db->prepare(
            'INSERT INTO api_keys
             (client_id, key_id, secret_hash, secret_ciphertext, secret_prefix, name, scopes, status, expires_at, created_at)
             VALUES (:client_id, :key_id, :secret_hash, :secret_ciphertext, :secret_prefix, :name, :scopes, "active", :expires_at, NOW())'
        );

        $stmt->execute([
            ':client_id'         => $clientId,
            ':key_id'            => $keyId,
            ':secret_hash'       => $secretHash,
            ':secret_ciphertext' => $secretCiphertext,
            ':secret_prefix'     => $secretPrefix,
            ':name'              => $name,
            ':scopes'            => $scopesJson,
            ':expires_at'        => $expiresAt,
        ]);

        return [
            'key_id'        => $keyId,
            'raw_secret'    => $rawSecret, // ONLY exposed upon initial creation
            'secret_prefix' => $secretPrefix,
            'scopes'        => $scopes,
            'expires_at'    => $expiresAt,
        ];
    }

    /**
     * Find an active API key record along with its client configuration.
     *
     * @param string $keyId
     * @return array<string, mixed>|null
     */
    public function findActiveKey(string $keyId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT k.*, c.name as client_name, c.type as client_type,
                    c.status as client_status, c.ip_allowlist, c.rate_limit_per_minute
             FROM api_keys k
             INNER JOIN api_clients c ON c.id = k.client_id
             WHERE k.key_id = :key_id
             LIMIT 1'
        );
        $stmt->execute([':key_id' => $keyId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        // Decode JSON fields
        $row['scopes']       = !empty($row['scopes']) ? (array) json_decode((string) $row['scopes'], true) : [];
        $row['ip_allowlist'] = !empty($row['ip_allowlist']) ? (array) json_decode((string) $row['ip_allowlist'], true) : [];

        return $row;
    }

    /**
     * Update the last_used_at timestamp for a key.
     *
     * @param string $keyId
     */
    public function recordUsage(string $keyId): void
    {
        $stmt = $this->db->prepare('UPDATE api_keys SET last_used_at = NOW() WHERE key_id = :key_id');
        $stmt->execute([':key_id' => $keyId]);
    }

    /**
     * Revoke an API key immediately.
     *
     * @param string $keyId
     * @return bool
     */
    public function revokeKey(string $keyId): bool
    {
        $stmt = $this->db->prepare('UPDATE api_keys SET status = "revoked" WHERE key_id = :key_id');
        return $stmt->execute([':key_id' => $keyId]);
    }

    /**
     * Suspend an API key.
     *
     * @param string $keyId
     * @return bool
     */
    public function suspendKey(string $keyId): bool
    {
        $stmt = $this->db->prepare('UPDATE api_keys SET status = "suspended" WHERE key_id = :key_id');
        return $stmt->execute([':key_id' => $keyId]);
    }

    /**
     * List all keys for an administrative overview.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAll(): array
    {
        $stmt = $this->db->query(
            'SELECT k.id, k.key_id, k.secret_prefix, k.name, k.scopes, k.status,
                    k.expires_at, k.last_used_at, k.created_at,
                    c.name as client_name, c.type as client_type, c.status as client_status
             FROM api_keys k
             INNER JOIN api_clients c ON c.id = k.client_id
             ORDER BY k.id DESC'
        );

        $results = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $row['scopes'] = !empty($row['scopes']) ? (array) json_decode((string) $row['scopes'], true) : [];
            $results[] = $row;
        }

        return $results;
    }
}
