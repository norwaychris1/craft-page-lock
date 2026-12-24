<?php

namespace urgesta\pagelock\utilities;

use Craft;
use craft\base\Utility;
use urgesta\pagelock\Plugin;
use urgesta\pagelock\services\ProtectedPages;

class ProtectedPagesUtility extends Utility
{
    public static function displayName(): string
    {
        return Craft::t('urgesta-page-lock', 'Protected pages');
    }

    public static function id(): string
    {
        return 'urgesta-page-lock-pages';
    }

    public static function icon(): ?string
    {
        return 'lock';
    }

    public static function contentHtml(): string
    {
        $rules = Plugin::getInstance()->rules->all();

        return Craft::$app->getView()->renderTemplate('urgesta-page-lock/cp/_utility.twig', [
            'pages' => ProtectedPages::forSite($rules),
            'patterns' => array_values(array_filter($rules, static fn(array $r) => $r['scope'] === 'pattern')),
            'named' => array_values(array_filter($rules, static fn(array $r) => $r['scope'] === 'named')),
        ]);
    }
}
