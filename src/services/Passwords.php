<?php

namespace urgesta\pagelock\services;

/** Hashes and checks page passwords with PHP's own password functions. */
class Passwords
{
    public const MIN_LENGTH = 4;

    public static function hash(string $password): string
    {
        if (strlen($password) < self::MIN_LENGTH) {
            throw new \InvalidArgumentException('A page password needs at least ' . self::MIN_LENGTH . ' characters.');
        }

        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Checks a password. When the rule does not exist the hash is empty, and a
     * dummy check is still run so a wrong rule id costs the same time as a wrong password.
     */
    public static function verify(string $password, ?string $hash): bool
    {
        if ($hash === null || $hash === '') {
            password_verify($password, self::dummy());

            return false;
        }

        return password_verify($password, $hash);
    }

    private static function dummy(): string
    {
        static $dummy = null;

        return $dummy ??= password_hash('page-lock-dummy', PASSWORD_DEFAULT);
    }
}
