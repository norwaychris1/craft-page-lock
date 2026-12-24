<?php

namespace urgesta\pagelock\console\controllers;

use craft\console\Controller;
use urgesta\pagelock\Plugin;
use yii\console\ExitCode;

/**
 * php craft urgesta-page-lock/rules/list
 * php craft urgesta-page-lock/rules/set <scope> <target> [password]
 * php craft urgesta-page-lock/rules/remove <id>
 */
class RulesController extends Controller
{
    public function actionList(): int
    {
        foreach (Plugin::getInstance()->rules->all() as $rule) {
            $this->stdout(sprintf("%d\t%s\t%s\n", $rule['id'], $rule['scope'], $rule['target']));
        }

        return ExitCode::OK;
    }

    /** Adds a rule, or changes the password of an existing one. Scope: entry, section, pattern or named. */
    public function actionSet(string $scope, string $target, ?string $password = null): int
    {
        $password ??= $this->passwordPrompt(['label' => 'Password: ']);

        try {
            $id = Plugin::getInstance()->rules->save($scope, $target, $password);
        } catch (\InvalidArgumentException $e) {
            $this->stderr($e->getMessage() . "\n");

            return ExitCode::USAGE;
        }

        $this->stdout("Rule $id saved.\n");

        return ExitCode::OK;
    }

    public function actionRemove(int $id): int
    {
        if (!Plugin::getInstance()->rules->remove($id)) {
            $this->stderr("No rule with id $id.\n");

            return ExitCode::UNSPECIFIED_ERROR;
        }
        $this->stdout("Rule $id removed.\n");

        return ExitCode::OK;
    }
}
