<?php

namespace urgesta\pagelock\services;

/**
 * Picks the rule that guards a page. Pure logic, no database.
 *
 * A rule is an array with "id", "scope" and "target". Scopes:
 *  - entry:   target is an entry id
 *  - section: target is a section handle
 *  - pattern: target is a URL path with * as a wildcard, for example "members/*"
 *  - named:   target is a name, used only by the {% pagelock 'name' %} tag
 *
 * The most specific rule wins: entry, then section, then the longest pattern.
 */
class RuleMatcher
{
    public const SCOPES = ['entry', 'section', 'pattern', 'named'];

    public static function match(array $rules, ?int $entryId, ?string $sectionHandle, string $path): ?array
    {
        $path = self::cleanPath($path);

        foreach ($rules as $rule) {
            if ($rule['scope'] === 'entry' && $entryId !== null && (int)$rule['target'] === $entryId) {
                return $rule;
            }
        }

        foreach ($rules as $rule) {
            if ($rule['scope'] === 'section' && $sectionHandle !== null && $rule['target'] === $sectionHandle) {
                return $rule;
            }
        }

        $best = null;
        foreach ($rules as $rule) {
            if ($rule['scope'] === 'pattern' && self::patternMatches((string)$rule['target'], $path)) {
                if ($best === null || strlen((string)$rule['target']) > strlen((string)$best['target'])) {
                    $best = $rule;
                }
            }
        }

        return $best;
    }

    /**
     * Names and patterns ignore capital letters and accents. MySQL 8 and MariaDB keep "Members" and "members",
     * or "Café" and "cafe", as one rule (their text columns ignore case and accents), so matching has to ignore
     * them too, on every database. An exact match still wins, so on PostgreSQL, where "Members" and "members"
     * can be two rules, each name keeps its own password.
     */
    public static function named(array $rules, string $name): ?array
    {
        foreach ($rules as $rule) {
            if ($rule['scope'] === 'named' && (string)$rule['target'] === $name) {
                return $rule;
            }
        }

        $key = self::fold($name);
        foreach ($rules as $rule) {
            if ($rule['scope'] === 'named' && self::fold((string)$rule['target']) === $key) {
                return $rule;
            }
        }

        return null;
    }

    public static function patternMatches(string $pattern, string $path): bool
    {
        $pattern = self::fold(self::cleanPath($pattern));
        $path = self::fold(self::cleanPath($path));

        // "members/*" guards the members page itself as well as everything below it.
        if (str_ends_with($pattern, '/*') && $path === substr($pattern, 0, -2)) {
            return true;
        }

        $regex = '~^' . str_replace('\*', '.*', preg_quote($pattern, '~')) . '$~u';

        return (bool)preg_match($regex, $path);
    }

    /** Lower case without accents, the way MySQL 8's utf8mb4_0900_ai_ci compares: "Café" and "CAFE" give "cafe". */
    public static function fold(string $text): string
    {
        if (class_exists(\Normalizer::class)) {
            $decomposed = \Normalizer::normalize($text, \Normalizer::FORM_D);
            if (is_string($decomposed)) {
                $text = (string)preg_replace('~\p{Mn}+~u', '', $decomposed);
            }
        }

        return mb_strtolower($text, 'UTF-8');
    }

    /** Leading and trailing slashes do not matter: "/news/" and "news" are the same page. */
    public static function cleanPath(string $path): string
    {
        $path = explode('?', $path, 2)[0];

        return trim($path, '/');
    }
}
