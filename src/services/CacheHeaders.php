<?php

namespace urgesta\pagelock\services;

/**
 * Headers for every page a rule guards, locked or not, so a CDN, a proxy or a
 * static page cache never keeps one visitor's unlocked copy for another.
 */
class CacheHeaders
{
    public static function forProtectedPage(): array
    {
        return [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'Vary' => 'Cookie',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];
    }
}
