<?php

declare(strict_types=1);

namespace App\Security;

use PDO;
use Throwable;

/**
 * ReplayGuard
 *
 * Enforces cryptographic timestamp window verification and nonce deduplication
 * to prevent replay attacks on API requests.
 */
class ReplayGuard
{
    /** Allowed clock skew in seconds (±5 minutes) */
    public const WINDOW_SECONDS = 300;

    /** TTL for nonce storage in seconds (10 minutes) */
    public const NONCE_TTL_SECONDS = 600;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Validate request timestamp against the allowed clock-drift window.
     *
     * @param int|string $timestamp Unix epoch seconds from X-GraamSetu-Timestamp
     * @param int|null $currentTime Optional current timestamp (for testing)
     * @return array{valid: bool, error: ?string}
     */
    public function validateTimestamp(mixed $timestamp, ?int $currentTime = null): array
    {
        if (empty($timestamp) || !is_numeric($timestamp)) {
            return [
                'valid' => false,
                'error' => 'Missing or malformed X-GraamSetu-Timestamp header.',
            ];
        }

        $ts  = (int) $timestamp;
        $now = $currentTime ?? time();

        $drift = abs($now - $ts);
        if ($drift > self::WINDOW_SECONDS) {
            return [
                'valid' => false,
                'error' => "Request timestamp clock skew ({$drift}s) exceeds the allowable threshold (" . self::WINDOW_SECONDS . "s).",
            ];
        }

        return ['valid' => true, 'error' => null];
    }

    /**
     * Validate that a nonce has not been previously observed for the given key ID.
     * If valid, records the nonce to prevent future replay.
     *
     * @param string $keyId Client key identifier
     * @param string $nonce Cryptographic single-use nonce
     * @param int|null $currentTime Optional request time
     * @return array{valid: bool, error: ?string}
     */
    public function validateAndRecordNonce(string $keyId, string $nonce, ?int $currentTime = null): array
    {
        $nonce = trim($nonce);
        if (strlen($nonce) < 16 || strlen($nonce) > 64 || !preg_match('/^[a-zA-Z0-9_\-]+$/', $nonce)) {
            return [
                'valid' => false,
                'error' => 'Invalid X-GraamSetu-Nonce format (must be 16-64 alphanumeric characters).',
            ];
        }

        $now = $currentTime ?? time();

        try {
            // Attempt to insert the nonce. Unique constraint uq_client_nonce guarantees single-use.
            $stmt = $this->db->prepare(
                'INSERT INTO api_nonces (client_key_id, nonce, request_time, created_at)
                 VALUES (:key_id, :nonce, :req_time, NOW())'
            );
            $stmt->execute([
                ':key_id'    => $keyId,
                ':nonce'     => $nonce,
                ':req_time'  => $now,
            ]);

            // Opportunistic cleanup (1% probability per request)
            if (random_int(1, 100) === 1) {
                $this->purgeExpiredNonces($now);
            }

            return ['valid' => true, 'error' => null];
        } catch (Throwable) {
            // Unique key collision signifies a replay attack
            return [
                'valid' => false,
                'error' => 'Replay attack detected: Nonce has already been consumed for this key.',
            ];
        }
    }

    /**
     * Purge nonces older than the allowable TTL window.
     *
     * @param int|null $currentTime
     * @return int Number of rows deleted
     */
    public function purgeExpiredNonces(?int $currentTime = null): int
    {
        $cutoff = ($currentTime ?? time()) - self::NONCE_TTL_SECONDS;
        $stmt   = $this->db->prepare('DELETE FROM api_nonces WHERE request_time < :cutoff');
        $stmt->execute([':cutoff' => $cutoff]);

        return $stmt->rowCount();
    }
}
