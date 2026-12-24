<?php

namespace urgesta\pagelock\services;

use Craft;
use craft\elements\Entry;

/** Lists the pages the rules guard. */
class ProtectedPages
{
    /**
     * @param array $rules rules as Rules::all() returns them
     * @param array<int,array{id:int,title:string,section:?string,uri:?string,site:?string}> $entries
     * @return array<int,array{title:string,uri:string,section:?string,site:?string,ruleId:int,scope:string,target:string}>
     */
    public static function compute(array $rules, array $entries): array
    {
        $out = [];
        foreach ($entries as $entry) {
            $uri = $entry['uri'] ?? null;
            if ($uri === null || $uri === '') {
                // Entries with no address are not pages a visitor can open.
                continue;
            }
            $rule = RuleMatcher::match($rules, $entry['id'], $entry['section'] ?? null, $uri === '__home__' ? '' : $uri);
            if ($rule === null) {
                continue;
            }
            $out[] = [
                'title' => (string)$entry['title'],
                'uri' => $uri,
                'section' => $entry['section'] ?? null,
                'site' => $entry['site'] ?? null,
                'ruleId' => $rule['id'],
                'scope' => $rule['scope'],
                'target' => (string)$rule['target'],
            ];
        }
        usort($out, static fn(array $a, array $b) => [$a['site'], $a['uri']] <=> [$b['site'], $b['uri']]);

        return $out;
    }

    /** Reads the entries from Craft and computes the list. */
    public static function forSite(array $rules, int $limit = 5000): array
    {
        $entries = [];
        $query = Entry::find()->status(null)->site('*')->unique()->uri(':notempty:')->limit($limit);
        foreach ($query->all() as $entry) {
            // Craft's own entry list shows a user only what they may view: same rule here.
            if (!Craft::$app->getElements()->canView($entry)) {
                continue;
            }
            $entries[] = [
                'id' => (int)$entry->id,
                'title' => (string)$entry->title,
                'section' => $entry->getSection()?->handle,
                'uri' => (string)$entry->uri,
                'site' => $entry->getSite()->handle,
            ];
        }

        return self::compute($rules, $entries);
    }
}
