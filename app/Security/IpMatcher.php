<?php

declare(strict_types=1);

namespace App\Security;

/**
 * IpMatcher
 *
 * Verifies whether a client IP address matches an allowlist supporting both exact IPv4
 * matches and CIDR subnet notation (e.g. 192.168.1.0/24).
 */
class IpMatcher
{
    /**
     * Determine if an IP matches an allowlist.
     * If allowlist is empty or null, access is unrestricted.
     *
     * @param string $ip Client IP address
     * @param array<int, string>|null $allowlist List of allowed IPs or CIDR subnets
     * @return bool
     */
    public static function isAllowed(string $ip, ?array $allowlist): bool
    {
        if (empty($allowlist)) {
            return true; // No restrictions defined
        }

        $ip = trim($ip);

        // Normalize localhost
        if ($ip === '::1') {
            $ip = '127.0.0.1';
        }

        foreach ($allowlist as $allowed) {
            $allowed = trim($allowed);
            if ($allowed === '') {
                continue;
            }

            if (str_contains($allowed, '/')) {
                if (self::matchesCidr($ip, $allowed)) {
                    return true;
                }
            } elseif ($ip === $allowed) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if an IPv4 address falls within a given CIDR block.
     *
     * @param string $ip
     * @param string $cidr e.g. 192.168.1.0/24
     * @return bool
     */
    public static function matchesCidr(string $ip, string $cidr): bool
    {
        [$subnet, $maskBits] = explode('/', $cidr, 2);
        $maskBits = (int) $maskBits;

        if ($maskBits < 0 || $maskBits > 32) {
            return false;
        }

        $ipLong     = ip2long($ip);
        $subnetLong = ip2long($subnet);

        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $mask = $maskBits === 0 ? 0 : (~0 << (32 - $maskBits));

        return ($ipLong & $mask) === ($subnetLong & $mask);
    }
}
