<?php

namespace urgesta\pagelock\services;

/**
 * The value of the unlock cookie: "ruleId.expiresAt.mac". The mac is an HMAC
 * made with a key that depends on the site's security key and on the rule's
 * current password hash, so changing a password logs everyone out of that rule.
 * Nothing about the visitor is in the token.
 */
class UnlockToken
{
    public static function sign(int $ruleId, int $expiresAt, string $secret, string $passwordHash): string
    {
        $body = $ruleId . '.' . $expiresAt;

        return $body . '.' . self::mac($body, $secret, $passwordHash);
    }

    public static function verify(?string $token, int $ruleId, string $secret, string $passwordHash, int $now): bool
    {
        if ($secret === '' || !is_string($token) || !preg_match('/^(\d+)\.(\d+)\.([A-Za-z0-9_-]+)$/', $token, $m)) {
            return false;
        }

        if ((int)$m[1] !== $ruleId || (int)$m[2] <= $now) {
            return false;
        }

        return hash_equals(self::mac($m[1] . '.' . $m[2], $secret, $passwordHash), $m[3]);
    }

    private static function mac(string $body, string $secret, string $passwordHash): string
    {
        $key = hash_hmac('sha256', $passwordHash, $secret, true);

        return rtrim(strtr(base64_encode(hash_hmac('sha256', $body, $key, true)), '+/', '-_'), '=');
    }
}
