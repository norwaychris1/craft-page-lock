<?php

namespace urgesta\pagelock\services;

/** Keeps the "go back to" address on this site: a path only, never another host. */
class ReturnUrl
{
    public static function clean(?string $url): string
    {
        $url = (string)$url;

        if ($url === '' || $url[0] !== '/' || str_starts_with($url, '//') || str_contains($url, '\\') || preg_match('/[\x00-\x1f]/', $url)) {
            return '/';
        }

        return $url;
    }
}
