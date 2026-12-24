<?php

namespace urgesta\pagelock\services;

/**
 * What the "Page password" field does when an entry is saved.
 * The field value is an array: "password" (new password, may be empty) and "remove" (a yes/no).
 * The password goes into a rule for the entry as a hash, and is never saved in the entry's own content.
 */
class EntryPassword
{
    public const NONE = 'none';
    public const SET = 'set';
    public const REMOVED = 'removed';

    public static function apply(Rules $rules, int $entryId, mixed $value): string
    {
        $password = '';
        $remove = false;
        if (is_array($value)) {
            $password = (string)($value['password'] ?? '');
            $remove = filter_var($value['remove'] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        if ($password !== '') {
            $rules->save('entry', (string)$entryId, $password);

            return self::SET;
        }

        if ($remove) {
            return $rules->removeByTarget('entry', (string)$entryId) ? self::REMOVED : self::NONE;
        }

        return self::NONE;
    }

    /** An error sentence for a new password that cannot be used, or null when it is fine. */
    public static function validate(mixed $value): ?string
    {
        $password = is_array($value) ? (string)($value['password'] ?? '') : '';
        if ($password !== '' && strlen($password) < Passwords::MIN_LENGTH) {
            return 'The page password needs at least ' . Passwords::MIN_LENGTH . ' characters.';
        }

        return null;
    }
}
