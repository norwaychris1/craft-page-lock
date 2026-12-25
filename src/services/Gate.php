<?php

namespace urgesta\pagelock\services;

use Craft;
use craft\web\View;
use yii\base\Component;
use yii\web\Response;

/**
 * Decides whether a page is open for this visitor, and builds the lock page.
 */
class Gate extends Component
{
    public const COOKIE_PREFIX = 'pagelock_';

    /** Returns the rules as an array of arrays. Plugin::init() sets it. */
    public ?\Closure $loadRules = null;

    public string $secret = '';

    /** How long an unlock lasts, in hours. */
    public int $cookieHours = 12;

    /** Site template to show instead of the built-in lock page. Empty uses the built-in one. */
    public string $lockTemplate = '';

    /** Clock override for tests. */
    public ?int $now = null;

    /**
     * @param array<string,string> $cookies the request's cookies by name
     * @return array{rule:?array,unlocked:bool}  rule is null when nothing guards the page
     */
    public function evaluate(?int $entryId, ?string $sectionHandle, string $path, array $cookies, ?string $name = null): array
    {
        $rules = $this->loadRules ? ($this->loadRules)() : [];
        $rule = $name !== null
            ? RuleMatcher::named($rules, $name)
            : RuleMatcher::match($rules, $entryId, $sectionHandle, $path);

        if ($rule === null) {
            return ['rule' => null, 'unlocked' => true];
        }

        $token = $cookies[self::cookieName($rule['id'])] ?? null;
        $ok = UnlockToken::verify($token, $rule['id'], $this->secret, $rule['passwordHash'], $this->time());

        return ['rule' => $rule, 'unlocked' => $ok];
    }

    /** True when this request holds a valid unlock cookie for the rule. */
    public function hasValidCookie(array $rule): bool
    {
        $token = $this->requestCookies()[self::cookieName((int)$rule['id'])] ?? null;

        return UnlockToken::verify($token, (int)$rule['id'], $this->secret, $rule['passwordHash'], $this->time());
    }

    public static function cookieName(int $ruleId): string
    {
        return self::COOKIE_PREFIX . $ruleId;
    }

    public function expiry(): int
    {
        return $this->time() + max(1, $this->cookieHours) * 3600;
    }

    public function issueToken(array $rule): string
    {
        return UnlockToken::sign($rule['id'], $this->expiry(), $this->secret, $rule['passwordHash']);
    }

    /** Checks the current site request against the rules. Returns a lock response, or null when the page may show. */
    public function checkRequest(): ?Response
    {
        $request = Craft::$app->getRequest();
        $element = Craft::$app->getUrlManager()->getMatchedElement();
        $entryId = null;
        $section = null;
        if ($element instanceof \craft\elements\Entry) {
            $entryId = (int)$element->getCanonicalId();
            $section = $element->getSection()?->handle;
        }

        return $this->respond(
            $this->evaluate($entryId, $section, $request->getPathInfo(), $this->requestCookies()),
            $request->getUrl()
        );
    }

    /** For the {% pagelock %} tag. Shows the lock page and ends the request when the page is locked. */
    public function enforceTag(?string $name = null): void
    {
        $request = Craft::$app->getRequest();
        $element = Craft::$app->getUrlManager()->getMatchedElement();
        $entryId = $element instanceof \craft\elements\Entry ? (int)$element->getCanonicalId() : null;
        $section = $element instanceof \craft\elements\Entry ? $element->getSection()?->handle : null;

        $response = $this->respond(
            $this->evaluate($entryId, $section, $request->getPathInfo(), $this->requestCookies(), $name),
            $request->getUrl()
        );

        if ($response !== null) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            $response->send();
            Craft::$app->end();
        }
    }

    /**
     * Applies the cache headers to guarded pages, and returns the lock page when the visitor is locked out.
     */
    private function respond(array $decision, string $returnUrl): ?Response
    {
        if ($decision['rule'] === null) {
            return null;
        }

        $this->applyHeaders(Craft::$app->getResponse());

        if ($decision['unlocked']) {
            return null;
        }

        return $this->lockResponse($decision['rule'], null, $returnUrl, 401);
    }

    public function lockResponse(array $rule, ?string $error, string $returnUrl, int $status): Response
    {
        $response = Craft::$app->getResponse();
        $response->setStatusCode($status);
        $response->format = Response::FORMAT_HTML;
        $this->applyHeaders($response);

        $vars = [
            'ruleId' => $rule['id'],
            'error' => $error,
            'returnUrl' => ReturnUrl::clean($returnUrl),
            'actionUrl' => \craft\helpers\UrlHelper::actionUrl('urgesta-page-lock/unlock/submit'),
        ];

        $view = Craft::$app->getView();
        $template = $this->lockTemplate !== '' ? $this->lockTemplate : 'urgesta-page-lock/lock.twig';
        $response->content = $view->renderTemplate($template, $vars, View::TEMPLATE_MODE_SITE);

        return $response;
    }

    public function applyHeaders(Response $response): void
    {
        foreach (CacheHeaders::forProtectedPage() as $name => $value) {
            $response->getHeaders()->set($name, $value);
        }
    }

    /** @return array<string,string> */
    private function requestCookies(): array
    {
        $out = [];
        $request = Craft::$app->getRequest();
        if (!$request instanceof \yii\web\Request) {
            // A GraphQL query run from a console command or a queue job has no cookies, so nothing is unlocked.
            return $out;
        }
        foreach ($request->getCookies() as $cookie) {
            if (str_starts_with($cookie->name, self::COOKIE_PREFIX)) {
                $out[$cookie->name] = (string)$cookie->value;
            }
        }

        return $out;
    }

    private function time(): int
    {
        return $this->now ?? time();
    }
}
