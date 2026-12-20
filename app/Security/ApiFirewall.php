<?php

declare(strict_types=1);

namespace App\Security;

use App\Repositories\ApiKeyRepository;
use App\Repositories\ApiSecurityEventRepository;
use PDO;

/**
 * ApiFirewall
 *
 * Core engine for the GraamSetu Hybrid API Firewall.
 * Orchestrates:
 *  - Public vs. Private API client identification
 *  - IP allowlist verification (with CIDR support)
 *  - Cryptographic timestamp clock-drift validation
 *  - Nonce single-use replay protection
 *  - HMAC-SHA256 signature verification
 *  - Sliding-window minute rate limiting
 *  - Granular RBAC scope authorization
 *  - Automated security event audit logging
 */
class ApiFirewall
{
    private PDO $db;
    private ApiKeyRepository $keyRepo;
    private ApiSecurityEventRepository $eventRepo;
    private ReplayGuard $replayGuard;
    private RateLimiter $rateLimiter;

    public function __construct(PDO $db)
    {
        $this->db          = $db;
        $this->keyRepo     = new ApiKeyRepository($db);
        $this->eventRepo   = new ApiSecurityEventRepository($db);
        $this->replayGuard = new ReplayGuard($db);
        $this->rateLimiter = new RateLimiter($db);
    }

    /**
     * Inspect and authenticate an incoming request against all firewall gates.
     *
     * @param string|null $requiredScope The scope required by the target endpoint (e.g. 'services:read', 'admin:manage')
     * @param array<string, mixed>|null $mockRequest Optional simulated request for testing
     * @return array{
     *   authenticated: bool,
     *   tier: string,
     *   key_id: ?string,
     *   client_id: ?int,
     *   client_name: ?string,
     *   scopes: array<int, string>,
     *   rate_limit: array<string, mixed>,
     *   error: ?string,
     *   status_code: int
     * }
     */
    public function inspect(?string $requiredScope = null, ?array $mockRequest = null): array
    {
        $req       = $mockRequest ?? $this->captureCurrentRequest();
        $headers   = $req['headers'];
        $method    = $req['method'];
        $uri       = $req['uri'];
        $body      = $req['body'];
        $ip        = $req['ip'];
        $userAgent = $req['user_agent'];

        // 1. Extract Key Identifier
        $keyId = $this->extractKeyId($headers);

        // ---------------------------------------------------------------------
        // UNKEYED / PUBLIC ACCESS GATE
        // ---------------------------------------------------------------------
        if ($keyId === null) {
            // Determine if the required scope permits public access
            $isPublicScope = $requiredScope === null
                || str_starts_with($requiredScope, 'public:')
                || in_array($requiredScope, ['services:read', 'businesses:read', 'announcements:read', 'search:read'], true);

            // If the endpoint strictly requires an authenticated scope (e.g. admin or private B2B)
            if (!$isPublicScope) {
                $this->eventRepo->log('missing_api_key', $uri, $method, $ip, $userAgent, null, null, [
                    'required_scope' => $requiredScope,
                ]);

                return [
                    'authenticated' => false,
                    'tier'          => 'anonymous',
                    'key_id'        => null,
                    'client_id'     => null,
                    'client_name'   => null,
                    'scopes'        => [],
                    'rate_limit'    => [],
                    'error'         => 'Authentication required: Missing API key.',
                    'status_code'   => 401,
                ];
            }

            // Public rate limit (60 requests/minute keyed by IP hash)
            $ipHash    = 'ip_' . hash('sha256', $ip);
            $rateLimit = $this->rateLimiter->check($ipHash, 60);

            if (!$rateLimit['allowed']) {
                $this->eventRepo->log('rate_limit_exceeded', $uri, $method, $ip, $userAgent, null, null, [
                    'rate_limit' => $rateLimit,
                ]);

                return [
                    'authenticated' => false,
                    'tier'          => 'public',
                    'key_id'        => null,
                    'client_id'     => null,
                    'client_name'   => null,
                    'scopes'        => ['public:*'],
                    'rate_limit'    => $rateLimit,
                    'error'         => 'Rate limit exceeded for public tier. Please retry in ' . $rateLimit['reset'] . 's.',
                    'status_code'   => 429,
                ];
            }

            return [
                'authenticated' => true,
                'tier'          => 'public',
                'key_id'        => null,
                'client_id'     => null,
                'client_name'   => 'Anonymous Public Client',
                'scopes'        => ['public:*'],
                'rate_limit'    => $rateLimit,
                'error'         => null,
                'status_code'   => 200,
            ];
        }

        // ---------------------------------------------------------------------
        // AUTHENTICATED KEY VALIDATION GATE
        // ---------------------------------------------------------------------
        $keyRecord = $this->keyRepo->findActiveKey($keyId);

        if (!$keyRecord) {
            $this->eventRepo->log('invalid_api_key', $uri, $method, $ip, $userAgent, $keyId, null);

            return [
                'authenticated' => false,
                'tier'          => 'unknown',
                'key_id'        => $keyId,
                'client_id'     => null,
                'client_name'   => null,
                'scopes'        => [],
                'rate_limit'    => [],
                'error'         => 'Invalid API key.',
                'status_code'   => 401,
            ];
        }

        $clientId   = (int) $keyRecord['client_id'];
        $clientName = (string) $keyRecord['client_name'];
        $tier       = (string) $keyRecord['client_type'];
        $keyStatus  = (string) $keyRecord['status'];
        $scopes     = (array) $keyRecord['scopes'];

        // 2. Check Key Status (Revocation / Suspension)
        if ($keyStatus === 'revoked') {
            $this->eventRepo->log('revoked_key_used', $uri, $method, $ip, $userAgent, $keyId, $clientId);

            return [
                'authenticated' => false,
                'tier'          => $tier,
                'key_id'        => $keyId,
                'client_id'     => $clientId,
                'client_name'   => $clientName,
                'scopes'        => $scopes,
                'rate_limit'    => [],
                'error'         => 'API key has been revoked.',
                'status_code'   => 401,
            ];
        }

        if ($keyStatus === 'suspended' || ($keyRecord['client_status'] ?? '') !== 'active') {
            $this->eventRepo->log('suspended_key_used', $uri, $method, $ip, $userAgent, $keyId, $clientId);

            return [
                'authenticated' => false,
                'tier'          => $tier,
                'key_id'        => $keyId,
                'client_id'     => $clientId,
                'client_name'   => $clientName,
                'scopes'        => $scopes,
                'rate_limit'    => [],
                'error'         => 'API key or client account is currently suspended.',
                'status_code'   => 403,
            ];
        }

        // 3. Check Expiry
        if (!empty($keyRecord['expires_at']) && strtotime((string) $keyRecord['expires_at']) < time()) {
            $this->eventRepo->log('expired_key_used', $uri, $method, $ip, $userAgent, $keyId, $clientId, [
                'expires_at' => $keyRecord['expires_at'],
            ]);

            return [
                'authenticated' => false,
                'tier'          => $tier,
                'key_id'        => $keyId,
                'client_id'     => $clientId,
                'client_name'   => $clientName,
                'scopes'        => $scopes,
                'rate_limit'    => [],
                'error'         => 'API key has expired.',
                'status_code'   => 401,
            ];
        }

        // 4. IP Allowlist Gate (Primarily for private server integrations)
        if (!empty($keyRecord['ip_allowlist'])) {
            if (!IpMatcher::isAllowed($ip, $keyRecord['ip_allowlist'])) {
                $this->eventRepo->log('ip_allowlist_violation', $uri, $method, $ip, $userAgent, $keyId, $clientId, [
                    'allowlist' => $keyRecord['ip_allowlist'],
                ]);

                return [
                    'authenticated' => false,
                    'tier'          => $tier,
                    'key_id'        => $keyId,
                    'client_id'     => $clientId,
                    'client_name'   => $clientName,
                    'scopes'        => $scopes,
                    'rate_limit'    => [],
                    'error'         => 'Forbidden: Client IP address is not authorized for this API key.',
                    'status_code'   => 403,
                ];
            }
        }

        // 5. Rate Limiting Gate (Key-based)
        $limit     = (int) ($keyRecord['rate_limit_per_minute'] ?? 60);
        $rateLimit = $this->rateLimiter->check($keyId, $limit);

        if (!$rateLimit['allowed']) {
            $this->eventRepo->log('rate_limit_exceeded', $uri, $method, $ip, $userAgent, $keyId, $clientId, [
                'rate_limit' => $rateLimit,
            ]);

            return [
                'authenticated' => false,
                'tier'          => $tier,
                'key_id'        => $keyId,
                'client_id'     => $clientId,
                'client_name'   => $clientName,
                'scopes'        => $scopes,
                'rate_limit'    => $rateLimit,
                'error'         => 'Rate limit exceeded. Please retry in ' . $rateLimit['reset'] . 's.',
                'status_code'   => 429,
            ];
        }

        // 6. Private Tier Security Invariants: Timestamp, Nonce, and HMAC Verification
        if ($tier === 'private' || str_starts_with($keyId, 'gs_live_')) {
            $timestamp = $this->extractHeader($headers, ['x-graamsetu-timestamp', 'http_x_graamsetu_timestamp']);
            $nonce     = $this->extractHeader($headers, ['x-graamsetu-nonce', 'http_x_graamsetu_nonce']);
            $signature = $this->extractHeader($headers, ['x-graamsetu-signature', 'http_x_graamsetu_signature']);

            // 6a. Timestamp validation (±300s window)
            $tsResult = $this->replayGuard->validateTimestamp($timestamp);
            if (!$tsResult['valid']) {
                $this->eventRepo->log('clock_drift_rejected', $uri, $method, $ip, $userAgent, $keyId, $clientId, [
                    'timestamp' => $timestamp,
                    'error'     => $tsResult['error'],
                ]);

                return [
                    'authenticated' => false,
                    'tier'          => $tier,
                    'key_id'        => $keyId,
                    'client_id'     => $clientId,
                    'client_name'   => $clientName,
                    'scopes'        => $scopes,
                    'rate_limit'    => $rateLimit,
                    'error'         => $tsResult['error'],
                    'status_code'   => 401,
                ];
            }

            // 6b. Nonce validation and single-use deduplication
            if ($nonce === null || $nonce === '') {
                $this->eventRepo->log('missing_nonce', $uri, $method, $ip, $userAgent, $keyId, $clientId);

                return [
                    'authenticated' => false,
                    'tier'          => $tier,
                    'key_id'        => $keyId,
                    'client_id'     => $clientId,
                    'client_name'   => $clientName,
                    'scopes'        => $scopes,
                    'rate_limit'    => $rateLimit,
                    'error'         => 'Missing required X-GraamSetu-Nonce header.',
                    'status_code'   => 400,
                ];
            }

            $nonceResult = $this->replayGuard->validateAndRecordNonce($keyId, $nonce, (int) $timestamp);
            if (!$nonceResult['valid']) {
                $this->eventRepo->log('replay_attack_blocked', $uri, $method, $ip, $userAgent, $keyId, $clientId, [
                    'nonce' => $nonce,
                ]);

                return [
                    'authenticated' => false,
                    'tier'          => $tier,
                    'key_id'        => $keyId,
                    'client_id'     => $clientId,
                    'client_name'   => $clientName,
                    'scopes'        => $scopes,
                    'rate_limit'    => $rateLimit,
                    'error'         => $nonceResult['error'],
                    'status_code'   => 409,
                ];
            }

            // 6c. HMAC-SHA256 Signature verification
            if ($signature === null || $signature === '') {
                $this->eventRepo->log('missing_signature', $uri, $method, $ip, $userAgent, $keyId, $clientId);

                return [
                    'authenticated' => false,
                    'tier'          => $tier,
                    'key_id'        => $keyId,
                    'client_id'     => $clientId,
                    'client_name'   => $clientName,
                    'scopes'        => $scopes,
                    'rate_limit'    => $rateLimit,
                    'error'         => 'Missing required X-GraamSetu-Signature header.',
                    'status_code'   => 401,
                ];
            }

            // Reconstruct the client secret in memory
            $ciphertext = (string) ($keyRecord['secret_ciphertext'] ?? '');
            $rawSecret  = !empty($ciphertext) ? MasterSecret::decryptSecret($ciphertext) : null;

            if ($rawSecret === null) {
                $this->eventRepo->log('secret_reconstruction_failed', $uri, $method, $ip, $userAgent, $keyId, $clientId);

                return [
                    'authenticated' => false,
                    'tier'          => $tier,
                    'key_id'        => $keyId,
                    'client_id'     => $clientId,
                    'client_name'   => $clientName,
                    'scopes'        => $scopes,
                    'rate_limit'    => $rateLimit,
                    'error'         => 'Security error: Cryptographic signature key verification failure.',
                    'status_code'   => 500,
                ];
            }

            $sigValid = HmacVerifier::verify($signature, $method, $uri, $timestamp, $nonce, $body, $rawSecret);
            // Also accept signature on relative API path (supporting clients that sign /api/v1/... directly)
            if (!$sigValid && str_starts_with($uri, '/graamsetu/public')) {
                $strippedUri = substr($uri, strlen('/graamsetu/public'));
                $sigValid = HmacVerifier::verify($signature, $method, $strippedUri, $timestamp, $nonce, $body, $rawSecret);
            }
            // Immediately wipe plaintext secret from memory
            unset($rawSecret);

            if (!$sigValid) {
                $this->eventRepo->log('invalid_signature', $uri, $method, $ip, $userAgent, $keyId, $clientId);

                return [
                    'authenticated' => false,
                    'tier'          => $tier,
                    'key_id'        => $keyId,
                    'client_id'     => $clientId,
                    'client_name'   => $clientName,
                    'scopes'        => $scopes,
                    'rate_limit'    => $rateLimit,
                    'error'         => 'Signature mismatch: HMAC-SHA256 request signature verification failed.',
                    'status_code'   => 401,
                ];
            }
        }

        // 7. Granular RBAC Scope Validation Gate
        if ($requiredScope !== null && !ScopeValidator::hasScope($requiredScope, $scopes)) {
            $this->eventRepo->log('insufficient_scope', $uri, $method, $ip, $userAgent, $keyId, $clientId, [
                'required_scope' => $requiredScope,
                'held_scopes'    => $scopes,
            ]);

            return [
                'authenticated' => false,
                'tier'          => $tier,
                'key_id'        => $keyId,
                'client_id'     => $clientId,
                'client_name'   => $clientName,
                'scopes'        => $scopes,
                'rate_limit'    => $rateLimit,
                'error'         => "Insufficient permissions: Missing required scope '{$requiredScope}'.",
                'status_code'   => 403,
            ];
        }

        // Record successful usage
        $this->keyRepo->recordUsage($keyId);

        return [
            'authenticated' => true,
            'tier'          => $tier,
            'key_id'        => $keyId,
            'client_id'     => $clientId,
            'client_name'   => $clientName,
            'scopes'        => $scopes,
            'rate_limit'    => $rateLimit,
            'error'         => null,
            'status_code'   => 200,
        ];
    }

    /**
     * Terminate the request and send a standardized JSON error response with rate limit headers.
     *
     * @param int $statusCode
     * @param string $errorCode
     * @param string $message
     * @param array<string, mixed> $rateLimit
     */
    public function sendError(int $statusCode, string $errorCode, string $message, array $rateLimit = []): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');

        if (!empty($rateLimit)) {
            header('X-RateLimit-Limit: ' . ($rateLimit['limit'] ?? 60));
            header('X-RateLimit-Remaining: ' . ($rateLimit['remaining'] ?? 0));
            header('X-RateLimit-Reset: ' . ($rateLimit['reset'] ?? 60));

            if ($statusCode === 429) {
                header('Retry-After: ' . ($rateLimit['reset'] ?? 60));
            }
        }

        echo json_encode([
            'error'       => true,
            'code'        => $errorCode,
            'message'     => $message,
            'status_code' => $statusCode,
            'timestamp'   => time(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Capture the current HTTP request environment.
     *
     * @return array{
     *   headers: array<string, string>,
     *   method: string,
     *   uri: string,
     *   body: string,
     *   ip: string,
     *   user_agent: ?string
     * }
     */
    private function captureCurrentRequest(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $val) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$headerName] = (string) $val;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $headerName = strtolower(str_replace('_', '-', $key));
                $headers[$headerName] = (string) $val;
            }
        }

        return [
            'headers'    => $headers,
            'method'     => strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            'uri'        => $_SERVER['REQUEST_URI'] ?? '/',
            'body'       => (string) file_get_contents('php://input'),
            'ip'         => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ];
    }

    /**
     * Extract Key ID from headers.
     *
     * @param array<string, string> $headers
     * @return string|null
     */
    private function extractKeyId(array $headers): ?string
    {
        $key = $this->extractHeader($headers, [
            'x-graamsetu-key',
            'http_x_graamsetu_key',
            'x-graamsetu-client-id',
            'http_x_graamsetu_client_id',
        ]);

        if ($key !== null) {
            return trim($key);
        }

        // Also check Authorization header: "Bearer gs_..." or "ApiKey gs_..."
        $auth = $this->extractHeader($headers, ['authorization', 'http_authorization']);
        if ($auth !== null) {
            if (preg_match('/^(?:Bearer|ApiKey)\s+(gs_[a-zA-Z0-9_]+)/i', trim($auth), $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Find header case-insensitively across possible alternative keys.
     *
     * @param array<string, string> $headers
     * @param array<int, string> $candidates
     * @return string|null
     */
    private function extractHeader(array $headers, array $candidates): ?string
    {
        foreach ($candidates as $name) {
            $lower = strtolower($name);
            if (isset($headers[$lower])) {
                return $headers[$lower];
            }
            if (isset($_SERVER[$name])) {
                return (string) $_SERVER[$name];
            }
            if (isset($_SERVER[strtoupper(str_replace('-', '_', $name))])) {
                return (string) $_SERVER[strtoupper(str_replace('-', '_', $name))];
            }
        }

        return null;
    }
}
