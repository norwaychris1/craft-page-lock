<?php

namespace urgesta\pagelock\controllers;

use Craft;
use craft\elements\Entry;
use craft\web\Controller;
use urgesta\pagelock\Plugin;
use urgesta\pagelock\services\RuleMatcher;
use yii\web\Response;

/** The control panel screen for rules. Admins only. */
class RulesController extends Controller
{
    public function beforeAction($action): bool
    {
        $this->requireAdmin(false);

        return parent::beforeAction($action);
    }

    public function actionIndex(): Response
    {
        $plugin = Plugin::getInstance();
        $rows = [];
        foreach ($plugin->rules->all() as $rule) {
            $label = $rule['target'];
            if ($rule['scope'] === 'entry') {
                $entry = Entry::find()->id((int)$rule['target'])->status(null)->site('*')->one();
                $label = $entry ? $entry->title . ' (id ' . $rule['target'] . ')' : 'Entry ' . $rule['target'] . ' (not found)';
            }
            // The password hash is never sent to the screen.
            $rows[] = ['id' => $rule['id'], 'scope' => $rule['scope'], 'target' => $rule['target'], 'label' => $label];
        }

        $sections = [];
        foreach (Craft::$app->getEntries()->getAllSections() as $section) {
            $sections[$section->handle] = $section->name;
        }

        return $this->renderTemplate('urgesta-page-lock/cp/rules.twig', [
            'rules' => $rows,
            'sections' => $sections,
            'scopes' => [
                'section' => 'Section',
                'pattern' => 'URL pattern',
                'named' => 'Name (for the Twig tag)',
            ],
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $request = Craft::$app->getRequest();
        $scope = (string)$request->getBodyParam('scope');
        $target = self::targetFor($scope, [
            'section' => $request->getBodyParam('section'),
            'pattern' => $request->getBodyParam('pattern'),
            'name' => $request->getBodyParam('name'),
        ]);
        $password = (string)$request->getBodyParam('password');

        if (!in_array($scope, ['section', 'pattern', 'named'], true)) {
            $this->setFailFlash('Choose what the password guards.');

            return $this->redirectToPostedUrl();
        }
        if ($scope === 'section' && Craft::$app->getEntries()->getSectionByHandle($target) === null) {
            $this->setFailFlash('That section does not exist.');

            return $this->redirectToPostedUrl();
        }

        try {
            Plugin::getInstance()->rules->save($scope, $target, $password);
        } catch (\InvalidArgumentException $e) {
            $this->setFailFlash($e->getMessage());

            return $this->redirectToPostedUrl();
        }

        $this->setSuccessFlash('The password is saved.');

        return $this->redirectToPostedUrl();
    }

    /** Picks the posted value that belongs to the chosen scope. The form has one box for each scope. */
    public static function targetFor(string $scope, array $posted): string
    {
        $key = ['section' => 'section', 'pattern' => 'pattern', 'named' => 'name'][$scope] ?? null;

        return $key === null ? '' : trim((string)($posted[$key] ?? ''));
    }

    public function actionDelete(): Response
    {
        $this->requirePostRequest();
        $id = (int)Craft::$app->getRequest()->getBodyParam('id');
        Plugin::getInstance()->rules->remove($id);
        $this->setSuccessFlash('The password is removed. The page is open again.');

        return $this->redirectToPostedUrl();
    }
}
