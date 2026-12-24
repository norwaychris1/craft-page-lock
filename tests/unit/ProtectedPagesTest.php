<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\services\ProtectedPages;

class ProtectedPagesTest extends TestCase
{
    private function entries(): array
    {
        return [
            ['id' => 1, 'title' => 'Home', 'section' => 'home', 'uri' => '__home__', 'site' => 'default'],
            ['id' => 2, 'title' => 'About', 'section' => 'pages', 'uri' => 'about', 'site' => 'default'],
            ['id' => 3, 'title' => 'News one', 'section' => 'news', 'uri' => 'news/one', 'site' => 'default'],
            ['id' => 4, 'title' => 'News two', 'section' => 'news', 'uri' => 'news/two', 'site' => 'default'],
            ['id' => 5, 'title' => 'Team', 'section' => 'pages', 'uri' => 'members/team', 'site' => 'default'],
            ['id' => 6, 'title' => 'No address', 'section' => 'news', 'uri' => null, 'site' => 'default'],
        ];
    }

    private function rule(int $id, string $scope, string $target): array
    {
        return ['id' => $id, 'scope' => $scope, 'target' => $target, 'passwordHash' => 'x'];
    }

    public function testNoRulesListsNothing(): void
    {
        $this->assertSame([], ProtectedPages::compute([], $this->entries()));
    }

    public function testAnEntryRuleListsThatEntry(): void
    {
        $list = ProtectedPages::compute([$this->rule(1, 'entry', '2')], $this->entries());
        $this->assertCount(1, $list);
        $this->assertSame('About', $list[0]['title']);
        $this->assertSame('entry', $list[0]['scope']);
    }

    public function testASectionRuleListsEveryEntryWithAnAddress(): void
    {
        $list = ProtectedPages::compute([$this->rule(1, 'section', 'news')], $this->entries());
        $this->assertSame(['News one', 'News two'], array_column($list, 'title'), 'The entry with no address is left out');
    }

    public function testAPatternRuleListsEntriesAtThoseAddresses(): void
    {
        $list = ProtectedPages::compute([$this->rule(1, 'pattern', 'members/*')], $this->entries());
        $this->assertSame(['Team'], array_column($list, 'title'));
    }

    public function testTheMostSpecificRuleIsTheOneShown(): void
    {
        $rules = [$this->rule(1, 'section', 'news'), $this->rule(2, 'entry', '3'), $this->rule(3, 'pattern', 'news/*')];
        $list = ProtectedPages::compute($rules, $this->entries());
        $byTitle = array_column($list, null, 'title');
        $this->assertSame('entry', $byTitle['News one']['scope']);
        $this->assertSame('section', $byTitle['News two']['scope']);
    }

    public function testNamedRulesGuardNoEntryAndAreNotListed(): void
    {
        $this->assertSame([], ProtectedPages::compute([$this->rule(1, 'named', 'team')], $this->entries()));
    }

    public function testTheHomepageIsMatchedAsTheEmptyPath(): void
    {
        $list = ProtectedPages::compute([$this->rule(1, 'pattern', '*')], $this->entries());
        $this->assertContains('Home', array_column($list, 'title'));
    }

    public function testRowsAreSortedByAddress(): void
    {
        $list = ProtectedPages::compute([$this->rule(1, 'pattern', '*')], $this->entries());
        $uris = array_column($list, 'uri');
        $sorted = $uris;
        sort($sorted);
        $this->assertSame($sorted, $uris);
    }

    /** forSite() needs a running Craft, so this checks the source: every entry goes through Craft's canView before it is listed. */
    public function testListSkipsEntriesTheUserMayNotView(): void
    {
        $src = (string)file_get_contents(__DIR__ . '/../../src/services/ProtectedPages.php');
        $this->assertMatchesRegularExpression('/foreach \(\$query->all\(\) as \$entry\) \{\s*\/\/[^\n]*\n\s*if \(!Craft::\$app->getElements\(\)->canView\(\$entry\)\) \{\s*continue;/', $src);
    }
}
