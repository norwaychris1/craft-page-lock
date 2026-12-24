<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\services\GqlGuard;

/** Review V778: guarded entries were readable through GraphQL without the password. */
class GqlGuardTest extends TestCase
{
    private array $rules = [
        ['id' => 1, 'scope' => 'entry', 'target' => '42', 'passwordHash' => 'h1'],
        ['id' => 2, 'scope' => 'section', 'target' => 'members', 'passwordHash' => 'h2'],
        ['id' => 3, 'scope' => 'pattern', 'target' => 'team/*', 'passwordHash' => 'h3'],
        ['id' => 4, 'scope' => 'named', 'target' => 'box', 'passwordHash' => 'h4'],
    ];

    public function testLockedRulesHideTheirEntries(): void
    {
        $h = GqlGuard::hidden($this->rules, fn() => false);
        $this->assertSame([42], $h['ids']);
        $this->assertSame(['members'], $h['sections']);
        $this->assertSame(['team/%', 'team'], $h['likes']);
    }

    public function testUnlockedRulesHideNothing(): void
    {
        $h = GqlGuard::hidden($this->rules, fn() => true);
        $this->assertSame(['ids' => [], 'sections' => [], 'likes' => []], $h);
    }

    public function testOnlyTheUnlockedRuleOpens(): void
    {
        $h = GqlGuard::hidden($this->rules, fn(array $r) => $r['id'] === 2);
        $this->assertSame([42], $h['ids']);
        $this->assertSame([], $h['sections']);
    }

    public function testLikeEscapesSqlWildcards(): void
    {
        $this->assertSame(['a\\_b\\%c/%', 'a\\_b\\%c'], GqlGuard::likes('/a_b%c/*/'));
        $this->assertSame(['news/2026'], GqlGuard::likes('news/2026'));
    }

    public function testCacheVariantChangesWithLockStateAndRules(): void
    {
        $locked = GqlGuard::cacheVariant($this->rules, fn() => false);
        $open = GqlGuard::cacheVariant($this->rules, fn(array $r) => $r['id'] === 1);
        $this->assertNotSame($locked, $open);
        $this->assertStringEndsWith(':1', $open);

        $changed = $this->rules;
        $changed[0]['passwordHash'] = 'new';
        $this->assertNotSame($locked, GqlGuard::cacheVariant($changed, fn() => false));
        $this->assertSame($locked, GqlGuard::cacheVariant(array_reverse($this->rules), fn() => false));
    }
}
