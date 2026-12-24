<?php

namespace urgesta\pagelock\services;

/**
 * Keeps guarded entries out of GraphQL answers (Review V778).
 *
 * A GraphQL request has no lock page to show, so an entry is left out of the answer while any entry,
 * section or pattern rule that guards it is still locked for that request (no valid unlock cookie).
 * Pure logic: it turns the rules into the three lists the entry query filters on.
 */
class GqlGuard
{
    /**
     * @param array<int,array{id:int,scope:string,target:string}> $rules
     * @param callable(array):bool $isUnlocked true when the request holds a valid unlock cookie for the rule
     * @return array{ids:int[],sections:string[],likes:string[]} entry ids, section handles and SQL LIKE patterns on the URI to leave out
     */
    public static function hidden(array $rules, callable $isUnlocked): array
    {
        $out = ['ids' => [], 'sections' => [], 'likes' => []];
        foreach ($rules as $rule) {
            if ($isUnlocked($rule)) {
                continue;
            }
            switch ($rule['scope']) {
                case 'entry':
                    $out['ids'][] = (int)$rule['target'];
                    break;
                case 'section':
                    $out['sections'][] = (string)$rule['target'];
                    break;
                case 'pattern':
                    foreach (self::likes((string)$rule['target']) as $like) {
                        $out['likes'][] = $like;
                    }
                    break;
            }
        }

        return $out;
    }

    /**
     * A short string that changes with the rules (and their passwords) and with which rules this request has
     * unlocked. Added to Craft's GraphQL cache key so cached answers never cross between lock states.
     *
     * @param array<int,array{id:int,scope:string,target:string,passwordHash:string}> $rules
     */
    public static function cacheVariant(array $rules, callable $isUnlocked): string
    {
        $state = [];
        $open = [];
        foreach ($rules as $rule) {
            $state[] = $rule['id'] . ':' . $rule['scope'] . ':' . $rule['target'] . ':' . ($rule['passwordHash'] ?? '');
            if ($isUnlocked($rule)) {
                $open[] = (int)$rule['id'];
            }
        }
        sort($state);
        sort($open);

        return md5(implode('|', $state)) . ':' . implode(',', $open);
    }

    /**
     * SQL LIKE patterns for a URL pattern, matched against an entry's URI (stored with no leading slash).
     * "members/*" also covers "members" itself, as RuleMatcher does.
     *
     * @return string[]
     */
    public static function likes(string $pattern): array
    {
        $pattern = RuleMatcher::cleanPath($pattern);
        $like = str_replace('*', '%', strtr($pattern, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']));
        $out = [$like];
        if (str_ends_with($pattern, '/*')) {
            $out[] = str_replace('*', '%', strtr(substr($pattern, 0, -2), ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']));
        }

        return $out;
    }
}
