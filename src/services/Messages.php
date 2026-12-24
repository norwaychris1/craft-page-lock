<?php

namespace urgesta\pagelock\services;

/** The plain sentences a visitor can see on the lock page. One place, so they stay short and consistent. */
class Messages
{
    public const WRONG = 'That password is not right. Please check it and try again.';

    public const EMPTY = 'Please type the password.';

    public static function tooMany(int $minutes): string
    {
        $minutes = max(1, $minutes);

        return 'Too many wrong tries. Please wait ' . $minutes . ' ' . ($minutes === 1 ? 'minute' : 'minutes') . ' and try again.';
    }
}
