<?php

declare(strict_types=1);

namespace App\Security;

/**
 * HmacVerifier
 *
 * Implements HMAC-SHA256 canonical request signing and verification.
 * Guarantees that method, path, timestamp, nonce, and request payload have not been
 * tampered with in transit.
 */
class HmacVerifier
{
    /**
     * Compute the canonical string representation of an HTTP request.
     *
     * Format:
     *   METHOD\n
     *   PATH\n
     *   TIMESTAMP\n
     *   NONCE\n
     *   SHA256_PAYLOAD_HEX
     *
     * @param string $method HTTP method (GET, POST, etc.)
     * @param string $path Request path (e.g. /api/v1/services)
     * @param int|string $timestamp Timestamp header value
     * @param string $nonce Single-use nonce header value
     * @param string $body Raw HTTP request body
     * @return string
     */
    public static function buildCanonicalString(
        string $method,
        string $path,
        mixed $timestamp,
        string $nonce,
        string $body = ''
    ): string {
        $cleanMethod  = strtoupper(trim($method));
        $cleanPath    = parse_url($path, PHP_URL_PATH) ?? $path;
        $cleanPath    = '/' . ltrim((string) $cleanPath, '/');
        $bodyHash     = hash('sha256', $body);

        return implode("\n", [
            $cleanMethod,
            $cleanPath,
            (string) $timestamp,
            trim($nonce),
            $bodyHash,
        ]);
    }

    /**
     * Generate an HMAC-SHA256 signature for a request.
     * Used by client integrations and test fixtures.
     *
     * @param string $method
     * @param string $path
     * @param int|string $timestamp
     * @param string $nonce
     * @param string $body
     * @param string $rawSecret Raw API key secret
     * @return string Hexadecimal signature string
     */
    public static function sign(
        string $method,
        string $path,
        mixed $timestamp,
        string $nonce,
        string $body,
        string $rawSecret
    ): string {
        $canonical = self::buildCanonicalString($method, $path, $timestamp, $nonce, $body);
        return hash_hmac('sha256', $canonical, $rawSecret);
    }

    /**
     * Verify whether a provided signature matches the canonical request in constant time.
     *
     * @param string $providedSignature Header X-GraamSetu-Signature
     * @param string $method
     * @param string $path
     * @param int|string $timestamp
     * @param string $nonce
     * @param string $body
     * @param string $rawSecret Raw secret of the client key
     * @return bool True if valid, false otherwise
     */
    public static function verify(
        string $providedSignature,
        string $method,
        string $path,
        mixed $timestamp,
        string $nonce,
        string $body,
        string $rawSecret
    ): bool {
        if (empty($providedSignature) || strlen($providedSignature) !== 64) {
            return false;
        }

        $expected = self::sign($method, $path, $timestamp, $nonce, $body, $rawSecret);
        return hash_equals($expected, strtolower(trim($providedSignature)));
    }
}
