<?php

declare(strict_types=1);

namespace App\Security;

/**
 * ScopeValidator
 *
 * Enforces fine-grained RBAC scope authorization on API operations.
 * Supports exact scopes (e.g. 'services:read') and wildcard scopes ('services:*', 'admin:*', '*').
 */
class ScopeValidator
{
    /**
     * Check whether a granted scope list satisfies a required scope.
     *
     * @param string $requiredScope e.g. 'services:read', 'complaints:write', 'admin:users:manage'
     * @param array<int, string> $grantedScopes List of scopes held by the client key
     * @return bool
     */
    public static function hasScope(string $requiredScope, array $grantedScopes): bool
    {
        if (in_array('*', $grantedScopes, true)) {
            return true;
        }

        if (in_array($requiredScope, $grantedScopes, true)) {
            return true;
        }

        // Check namespace wildcards (e.g. 'services:*' satisfies 'services:read')
        $parts = explode(':', $requiredScope);
        if (count($parts) >= 2) {
            $prefixWildcard = $parts[0] . ':*';
            if (in_array($prefixWildcard, $grantedScopes, true)) {
                return true;
            }
        }

        return false;
    }
}
