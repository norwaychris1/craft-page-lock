<?php

namespace urgesta\pagelock;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterTemplateRootsEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\services\Fields;
use craft\services\Utilities;
use craft\web\UrlManager;
use urgesta\pagelock\fields\PagePassword;
use urgesta\pagelock\utilities\ProtectedPagesUtility;
use craft\web\Controller as WebController;
use craft\controllers\TemplatesController;
use craft\web\View;
use urgesta\pagelock\models\Settings;
use urgesta\pagelock\services\Gate;
use urgesta\pagelock\services\GqlGuard;
use craft\elements\db\ElementQuery;
use craft\elements\db\EntryQuery;
use craft\events\CancelableEvent;
use craft\events\ExecuteGqlQueryEvent;
use craft\services\Gql;
use urgesta\pagelock\services\RateLimiter;
use urgesta\pagelock\services\Rules;
use urgesta\pagelock\twig\Extension;
use yii\base\ActionEvent;
use yii\base\Event;

/**
 * Page Lock: password-protect front-end pages.
 *
 * @property-read Gate $gate
 * @property-read Rules $rules
 * @property-read RateLimiter $limiter
 * @method Settings getSettings()
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = true;

    public bool $hasCpSection = true;

    public static function config(): array
    {
        return [
            'components' => [
                'gate' => ['class' => Gate::class],
                'rules' => ['class' => Rules::class],
                'limiter' => ['class' => RateLimiter::class],
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        $settings = $this->getSettings();
        $secret = (string)Craft::$app->getConfig()->getGeneral()->securityKey;

        $this->gate->secret = $secret;
        $this->gate->cookieHours = $settings->cookieHours;
        $this->gate->lockTemplate = $settings->lockTemplate;
        $this->gate->loadRules = fn() => $this->rules->all();

        $this->limiter->secret = $secret;
        $this->limiter->maxTries = $settings->maxTries;
        $this->limiter->windowSeconds = $settings->blockMinutes * 60;

        Craft::$app->getView()->registerTwigExtension(new Extension());

        // The lock page and form live in this plugin's templates folder, for site templates to include too.
        Event::on(
            View::class,
            View::EVENT_REGISTER_SITE_TEMPLATE_ROOTS,
            function (RegisterTemplateRootsEvent $event) {
                $event->roots['urgesta-page-lock'] = __DIR__ . '/templates';
            }
        );

        // {% hook 'pagelock-form' %} in a buyer's lock template prints the form.
        Craft::$app->getView()->hook('pagelock-form', function (array &$context) {
            return Craft::$app->getView()->renderTemplate(
                'urgesta-page-lock/_form.twig',
                $context,
                View::TEMPLATE_MODE_SITE
            );
        });

        Event::on(Fields::class, Fields::EVENT_REGISTER_FIELD_TYPES, function (RegisterComponentTypesEvent $event) {
            $event->types[] = PagePassword::class;
        });

        Event::on(Utilities::class, Utilities::EVENT_REGISTER_UTILITIES, function (RegisterComponentTypesEvent $event) {
            $event->types[] = ProtectedPagesUtility::class;
        });

        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_CP_URL_RULES, function (RegisterUrlRulesEvent $event) {
            $event->rules['urgesta-page-lock'] = 'urgesta-page-lock/rules/index';
        });

        $this->guardGraphql();

        $request = Craft::$app->getRequest();
        if ($request->getIsSiteRequest() && !$request->getIsConsoleRequest()) {
            Event::on(
                TemplatesController::class,
                WebController::EVENT_BEFORE_ACTION,
                function (ActionEvent $event) use ($request) {
                    if ($event->action->id !== 'render' || $request->getIsLivePreview()) {
                        return;
                    }
                    $locked = $this->gate->checkRequest();
                    if ($locked !== null) {
                        $event->isValid = false;
                    }
                }
            );
        }
    }

    /**
     * GraphQL has no lock page, so guarded entries are left out of its answers unless the request holds
     * the rule's unlock cookie (Review V778: the entries were readable through GraphQL without the password).
     */
    private function guardGraphql(): void
    {
        // Craft caches GraphQL answers by query and variables. Add the rules and this request's unlocked rule ids
        // as an extra variable (GraphQL ignores variables the query does not declare), so an answer cached for an
        // unlocked visitor is never served to a locked one, and a new or changed rule is never hidden by the cache.
        Event::on(Gql::class, Gql::EVENT_BEFORE_EXECUTE_GQL_QUERY, function (ExecuteGqlQueryEvent $event) {
            $rules = $this->rules->all();
            if (!$rules) {
                return;
            }
            $event->variables = ($event->variables ?? []) + ['__pagelock' => GqlGuard::cacheVariant($rules, fn(array $rule) => $this->gate->hasValidCookie($rule))];
        });

        Event::on(EntryQuery::class, ElementQuery::EVENT_AFTER_PREPARE, function (CancelableEvent $event) {
            $controller = Craft::$app->controller;
            if ($controller === null || $controller->id !== 'graphql') {
                return;
            }
            /** @var EntryQuery $query */
            $query = $event->sender;
            if ($query->subQuery === null) {
                return;
            }
            $hidden = GqlGuard::hidden($this->rules->all(), fn(array $rule) => $this->gate->hasValidCookie($rule));
            if ($hidden['ids']) {
                $query->subQuery->andWhere(['not in', 'elements.id', $hidden['ids']]);
            }
            $sectionIds = [];
            foreach ($hidden['sections'] as $handle) {
                $section = Craft::$app->getEntries()->getSectionByHandle($handle);
                if ($section !== null) {
                    $sectionIds[] = $section->id;
                }
            }
            if ($sectionIds) {
                $query->subQuery->andWhere(['not in', 'entries.sectionId', $sectionIds]);
            }
            foreach ($hidden['likes'] as $like) {
                $query->subQuery->andWhere(['or', ['elements_sites.uri' => null], ['not like', 'elements_sites.uri', $like, false]]);
            }
        });
    }

    public function getCpNavItem(): ?array
    {
        $item = parent::getCpNavItem();
        $item['label'] = Craft::t('urgesta-page-lock', 'Page Lock');

        return $item;
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('urgesta-page-lock/settings.twig', [
            'settings' => $this->getSettings(),
            'overrides' => Craft::$app->getConfig()->getConfigFromFile($this->handle),
        ]);
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }
}
