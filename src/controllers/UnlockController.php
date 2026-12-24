<?php

namespace urgesta\pagelock\controllers;

use Craft;
use craft\web\Controller;
use urgesta\pagelock\Plugin;
use urgesta\pagelock\services\Gate;
use urgesta\pagelock\services\Messages;
use urgesta\pagelock\services\Passwords;
use urgesta\pagelock\services\ReturnUrl;
use yii\web\Cookie;
use yii\web\Response;

/**
 * POST /actions/urgesta-page-lock/unlock/submit with ruleId, password and returnUrl.
 */
class UnlockController extends Controller
{
    protected array|bool|int $allowAnonymous = ['submit'];

    public function actionSubmit(): Response
    {
        $this->requirePostRequest();

        $plugin = Plugin::getInstance();
        $request = Craft::$app->getRequest();
        $ruleId = (int)$request->getBodyParam('ruleId');
        $password = (string)$request->getBodyParam('password');
        $returnUrl = ReturnUrl::clean((string)$request->getBodyParam('returnUrl'));

        $rule = $plugin->rules->find($ruleId);
        if ($rule !== null && $password === '') {
            // Nothing was typed, so it is not counted as a wrong try.
            return $plugin->gate->lockResponse($rule, Messages::EMPTY, $returnUrl, 401);
        }
        $key = $plugin->limiter->key($request->getUserIP(), $ruleId);

        if ($rule === null) {
            Passwords::verify($password, null);
            $plugin->limiter->recordFailure($key);

            return $plugin->gate->lockResponse(['id' => $ruleId], Messages::WRONG, $returnUrl, 401);
        }

        if ($plugin->limiter->isBlocked($key)) {
            return $plugin->gate->lockResponse($rule, Messages::tooMany($plugin->getSettings()->blockMinutes), $returnUrl, 429);
        }

        if (!Passwords::verify($password, $rule['passwordHash'])) {
            $plugin->limiter->recordFailure($key);

            return $plugin->gate->lockResponse($rule, Messages::WRONG, $returnUrl, 401);
        }

        $plugin->limiter->clear($key);

        $response = $this->redirect($returnUrl);
        $plugin->gate->applyHeaders($response);
        $response->getCookies()->add(new Cookie([
            'name' => Gate::cookieName($rule['id']),
            'value' => $plugin->gate->issueToken($rule),
            'expire' => $plugin->gate->expiry(),
            'path' => '/',
            'httpOnly' => true,
            'secure' => $request->getIsSecureConnection(),
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));

        return $response;
    }
}
