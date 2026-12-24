<?php

namespace urgesta\pagelock\services;

use yii\base\Component;
use yii\db\Connection;
use yii\db\Query;

/** Stores the rules. Only a password hash is kept, never the password. */
class Rules extends Component
{
    public const TABLE = '{{%pagelock_rules}}';

    public ?Connection $connection = null;

    public function getDb(): Connection
    {
        return $this->connection ?? \Craft::$app->getDb();
    }

    /** @return array<int,array{id:int,scope:string,target:string,passwordHash:string}> */
    public function all(): array
    {
        $rows = (new Query())
            ->select(['id', 'scope', 'target', 'passwordHash'])
            ->from(self::TABLE)
            ->orderBy('id')
            ->all($this->getDb());

        return array_map(static fn(array $r) => [
            'id' => (int)$r['id'],
            'scope' => (string)$r['scope'],
            'target' => (string)$r['target'],
            'passwordHash' => (string)$r['passwordHash'],
        ], $rows);
    }

    public function find(int $id): ?array
    {
        foreach ($this->all() as $rule) {
            if ($rule['id'] === $id) {
                return $rule;
            }
        }

        return null;
    }

    /** Adds a rule, or sets a new password on the rule that already has this scope and target. Returns the id. */
    public function save(string $scope, string $target, string $password): int
    {
        if (!in_array($scope, RuleMatcher::SCOPES, true)) {
            throw new \InvalidArgumentException('Scope must be one of: ' . implode(', ', RuleMatcher::SCOPES) . '.');
        }

        $target = trim($target);
        if ($scope === 'entry' && !ctype_digit($target)) {
            throw new \InvalidArgumentException('An entry rule needs the entry id as its target.');
        }
        if ($scope === 'pattern') {
            $target = RuleMatcher::cleanPath($target);
        }
        if ($target === '' || strlen($target) > 255) {
            throw new \InvalidArgumentException('The target must be 1 to 255 characters.');
        }

        $hash = Passwords::hash($password);
        $db = $this->getDb();

        $id = (new Query())->select('id')->from(self::TABLE)
            ->where(['scope' => $scope, 'target' => $target])->scalar($db);

        if ($id !== false) {
            $db->createCommand()->update(self::TABLE, ['passwordHash' => $hash], ['id' => $id])->execute();

            return (int)$id;
        }

        $db->createCommand()->insert(self::TABLE, [
            'scope' => $scope,
            'target' => $target,
            'passwordHash' => $hash,
            'dateCreated' => gmdate('Y-m-d H:i:s'),
        ])->execute();

        return (int)$db->getLastInsertID();
    }

    public function removeByTarget(string $scope, string $target): bool
    {
        return $this->getDb()->createCommand()->delete(self::TABLE, ['scope' => $scope, 'target' => $target])->execute() > 0;
    }

    public function hasTarget(string $scope, string $target): bool
    {
        return (new Query())->from(self::TABLE)->where(['scope' => $scope, 'target' => $target])->exists($this->getDb());
    }

    public function remove(int $id): bool
    {
        return $this->getDb()->createCommand()->delete(self::TABLE, ['id' => $id])->execute() > 0;
    }
}
