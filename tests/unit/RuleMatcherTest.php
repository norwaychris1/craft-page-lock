<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\services\RuleMatcher;

class RuleMatcherTest extends TestCase
{
    private function rules(): array
    {
        return [
            ['id' => 1, 'scope' => 'pattern', 'target' => 'members/*', 'passwordHash' => 'h'],
            ['id' => 2, 'scope' => 'section', 'target' => 'news', 'passwordHash' => 'h'],
            ['id' => 3, 'scope' => 'entry', 'target' => '42', 'passwordHash' => 'h'],
            ['id' => 4, 'scope' => 'pattern', 'target' => 'members/gold/*', 'passwordHash' => 'h'],
            ['id' => 5, 'scope' => 'named', 'target' => 'team', 'passwordHash' => 'h'],
        ];
    }

    public function testEntryRuleWinsOverSectionAndPattern(): void
    {
        $this->assertSame(3, RuleMatcher::match($this->rules(), 42, 'news', 'members/a')['id']);
    }

    public function testSectionRuleWinsOverPattern(): void
    {
        $this->assertSame(2, RuleMatcher::match($this->rules(), 7, 'news', 'members/a')['id']);
    }

    public function testLongestPatternWins(): void
    {
        $this->assertSame(4, RuleMatcher::match($this->rules(), null, null, 'members/gold/page')['id']);
        $this->assertSame(1, RuleMatcher::match($this->rules(), null, null, 'members/page')['id']);
    }

    public function testNoRuleMeansOpen(): void
    {
        $this->assertNull(RuleMatcher::match($this->rules(), 99, 'blog', 'about'));
    }

    public function testSlashesAndQueryStringDoNotMatter(): void
    {
        $this->assertSame(1, RuleMatcher::match($this->rules(), null, null, '/members/x/?a=1')['id']);
    }

    public function testWildcardNeedsSomethingAfterThePrefix(): void
    {
        $this->assertNull(RuleMatcher::match($this->rules(), null, null, 'membership'));
        $this->assertNull(RuleMatcher::match($this->rules(), null, null, 'other/members/x'));
    }

    public function testPrefixPatternAlsoGuardsThePrefixPageItself(): void
    {
        $this->assertSame(1, RuleMatcher::match($this->rules(), null, null, 'members')['id']);
        $this->assertSame(1, RuleMatcher::match($this->rules(), null, null, '/members/')['id']);
    }

    public function testRegexCharactersInAPatternAreLiteral(): void
    {
        $this->assertTrue(RuleMatcher::patternMatches('a.b', 'a.b'));
        $this->assertFalse(RuleMatcher::patternMatches('a.b', 'axb'));
    }

    public function testNamedRulesOnlyMatchByName(): void
    {
        $this->assertNull(RuleMatcher::match($this->rules(), null, null, 'team'));
        $this->assertSame(5, RuleMatcher::named($this->rules(), 'team')['id']);
        $this->assertNull(RuleMatcher::named($this->rules(), 'nope'));
    }

    public function testExactNameWinsWhenTwoRulesDifferOnlyInCapitals(): void
    {
        // PostgreSQL can keep "Members" and "members" as two rules; each name keeps its own rule.
        $rules = [
            ['id' => 1, 'scope' => 'named', 'target' => 'Members', 'passwordHash' => 'h'],
            ['id' => 2, 'scope' => 'named', 'target' => 'members', 'passwordHash' => 'h'],
        ];
        $this->assertSame(1, RuleMatcher::named($rules, 'Members')['id']);
        $this->assertSame(2, RuleMatcher::named($rules, 'members')['id']);
        $this->assertSame(1, RuleMatcher::named($rules, 'MEMBERS')['id']);
    }

    public function testPathThatIsNotValidUtf8IsStillGuarded(): void
    {
        $this->assertNotNull(RuleMatcher::match($this->rules(), null, null, "members/\xFFpage"));
    }
}
