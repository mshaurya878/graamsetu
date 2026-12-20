<?php

declare(strict_types=1);

namespace App\Security;

use RuntimeException;

/**
 * MasterSecret
 *
 * Secure loader and provider for the external master secret located outside the web root.
 * Used exclusively for cryptographic key-derivation and HMAC hashing of API keys.
 *
 * SECURITY INVARIANTS:
 * 1. The master secret value is NEVER printed, logged, or returned in error messages.
 * 2. Secrets are compared using timing-attack safe hash_equals().
 * 3. File access is protected from web exposure.
 */
final class MasterSecret
{
    private static ?string $cachedSecret = null;

    /**
     * Private constructor to enforce static usage.
     */
    private function __construct()
    {
    }

    /**
     * Retrieve the master secret from the secure external storage.
     *
     * @param string|null $customPath Optional custom path (primarily for automated testing)
     * @return string The raw master secret
     * @throws RuntimeException If GRAAMSETU_MASTER_SECRET_PATH is missing or the file cannot be read
     */
    public static function getSecret(?string $customPath = null): string
    {
        if (self::$cachedSecret !== null && $customPath === null) {
            return self::$cachedSecret;
        }

        if ($customPath !== null) {
            $path = $customPath;
        } else {
            $envPath = getenv('GRAAMSETU_MASTER_SECRET_PATH');
            if ($envPath === false || trim((string) $envPath) === '') {
                $envPath = $_ENV['GRAAMSETU_MASTER_SECRET_PATH'] ?? '';
            }
            $path = trim((string) $envPath);
            if ($path === '') {
                throw new RuntimeException('Security configuration error: GRAAMSETU_MASTER_SECRET_PATH environment variable is required.');
            }
        }

        if (!file_exists($path) || !is_readable($path)) {
            throw new RuntimeException('Security configuration error: Master secret key store is not accessible.');
        }

        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            throw new RuntimeException('Security configuration error: Master secret key store is empty or invalid.');
        }

        $secret = trim($content);

        if ($customPath === null) {
            self::$cachedSecret = $secret;
        }

        return $secret;
    }

    /**
     * Compute a secure HMAC-SHA256 hash of a raw API secret using the master secret as key.
     *
     * @param string $rawSecret The raw API key secret provided to the client
     * @param string|null $customPath Optional custom master secret path
     * @return string 64-character lowercase hex digest
     */
    public static function hashSecret(string $rawSecret, ?string $customPath = null): string
    {
        $master = self::getSecret($customPath);
        return hash_hmac('sha256', $rawSecret, $master);
    }

    /**
     * Encrypt a raw secret using AES-256-GCM with the master secret.
     * Allows the server to reconstruct the secret in memory solely for HMAC verification
     * without ever storing plaintext in the database.
     *
     * @param string $rawSecret
     * @param string|null $customPath
     * @return string Base64 encoded payload: iv::tag::ciphertext
     */
    public static function encryptSecret(string $rawSecret, ?string $customPath = null): string
    {
        $masterKey = hash('sha256', self::getSecret($customPath), true); // 32-byte binary key
        $iv        = random_bytes(12); // Standard 96-bit GCM IV
        $tag       = '';

        $ciphertext = openssl_encrypt(
            $rawSecret,
            'aes-256-gcm',
            $masterKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed.');
        }

        return base64_encode($iv . '::' . $tag . '::' . $ciphertext);
    }

    /**
     * Decrypt an AES-256-GCM encrypted secret using the master secret.
     *
     * @param string $encryptedPayload Base64 encoded payload
     * @param string|null $customPath
     * @return string|null Decrypted secret or null if decryption fails / tampered
     */
    public static function decryptSecret(string $encryptedPayload, ?string $customPath = null): ?string
    {
        $decoded = base64_decode($encryptedPayload, true);
        if ($decoded === false) {
            return null;
        }

        $parts = explode('::', $decoded, 3);
        if (count($parts) !== 3) {
            return null;
        }

        [$iv, $tag, $ciphertext] = $parts;
        $masterKey = hash('sha256', self::getSecret($customPath), true);

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $masterKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        return $plaintext !== false ? $plaintext : null;
    }

    /**
     * Verify whether a raw API secret matches the stored hash in constant time.
     *
     * @param string $rawSecret The unhashed API secret provided by the client
     * @param string $storedHash The 64-char hash stored in the database
     * @param string|null $customPath Optional custom master secret path
     * @return bool True if valid, false otherwise
     */
    public static function verifySecret(string $rawSecret, string $storedHash, ?string $customPath = null): bool
    {
        $computed = self::hashSecret($rawSecret, $customPath);
        return hash_equals($storedHash, $computed);
    }

    /**
     * Reset the in-memory cached secret (primarily used by test teardowns).
     */
    public static function clearCache(): void
    {
        self::$cachedSecret = null;
    }
}
