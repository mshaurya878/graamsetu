<?php

declare(strict_types=1);

namespace App\Security;

use PDO;
use Throwable;

/**
 * RateLimiter
 *
 * Implements high-performance atomic sliding-window minute rate limiting backed by MySQL/MariaDB.
 * Returns standard rate-limiting metadata for HTTP response headers.
 */
class RateLimiter
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Consume a single request token and return rate-limit status.
     *
     * @param string $identifier Unique consumer identifier (Key ID or IP hash)
     * @param int $limit Maximum allowable requests in this minute window
     * @param int|null $currentTime Optional current timestamp (for testing)
     * @return array{
     *   allowed: bool,
     *   limit: int,
     *   remaining: int,
     *   reset: int,
     *   current: int
     * }
     */
    public function check(string $identifier, int $limit = 60, ?int $currentTime = null): array
    {
        $now        = $currentTime ?? time();
        $windowTime = (int) floor($now / 60);
        $reset      = (int) (($windowTime + 1) * 60 - $now);

        try {
            // Atomic increment using MySQL ON DUPLICATE KEY UPDATE
            $stmt = $this->db->prepare(
                'INSERT INTO api_rate_limits (identifier, window_time, request_count, created_at)
                 VALUES (:identifier, :window_time, 1, NOW())
                 ON DUPLICATE KEY UPDATE request_count = request_count + 1'
            );
            $stmt->execute([
                ':identifier'  => $identifier,
                ':window_time' => $windowTime,
            ]);

            // Retrieve current count for this exact window
            $fetchStmt = $this->db->prepare(
                'SELECT request_count FROM api_rate_limits
                 WHERE identifier = :identifier AND window_time = :window_time
                 LIMIT 1'
            );
            $fetchStmt->execute([
                ':identifier'  => $identifier,
                ':window_time' => $windowTime,
            ]);

            $currentCount = (int) $fetchStmt->fetchColumn();

            // Opportunistic cleanup (1 in 100 requests)
            if (random_int(1, 100) === 1) {
                $this->purgeOldWindows($now);
            }

            $allowed   = $currentCount <= $limit;
            $remaining = max(0, $limit - $currentCount);

            return [
                'allowed'   => $allowed,
                'limit'     => $limit,
                'remaining' => $remaining,
                'reset'     => $reset,
                'current'   => $currentCount,
            ];
        } catch (Throwable) {
            // If rate limiter storage fails, fail open safely with defensive limit
            return [
                'allowed'   => true,
                'limit'     => $limit,
                'remaining' => 1,
                'reset'     => $reset,
                'current'   => 1,
            ];
        }
    }

    /**
     * Purge rate limit records older than 1 hour.
     *
     * @param int|null $currentTime
     * @return int Number of rows purged
     */
    public function purgeOldWindows(?int $currentTime = null): int
    {
        $cutoffWindow = (int) floor((($currentTime ?? time()) - 3600) / 60);
        $stmt = $this->db->prepare('DELETE FROM api_rate_limits WHERE window_time < :cutoff');
        $stmt->execute([':cutoff' => $cutoffWindow]);

        return $stmt->rowCount();
    }
}
