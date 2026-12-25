<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;

/** Checks the files the Craft Plugin Store reads. */
class PackageTest extends TestCase
{
    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public function testComposerJsonFitsThePluginStore(): void
    {
        $c = json_decode(file_get_contents($this->root() . '/composer.json'), true);
        $this->assertSame('craft-plugin', $c['type']);
        $this->assertSame('proprietary', $c['license'], 'The Craft License is "proprietary" in composer.json');
        $this->assertArrayNotHasKey('version', $c, 'The version comes from the git tag');
        $this->assertArrayHasKey('craftcms/cms', $c['require']);
        $this->assertSame('urgesta-page-lock', $c['extra']['handle']);
        $this->assertArrayHasKey('changelogUrl', $c['extra']);
    }

    public function testLicenseIsTheCraftLicense(): void
    {
        $l = file_get_contents($this->root() . '/LICENSE.md');
        $this->assertStringStartsWith('# The Craft License', $l);
        $this->assertStringContainsString('Copyright © Urgesta AS', $l);
        $this->assertStringNotContainsString('YOUR_NAME_HERE', $l);
    }

    public function testChangelogHeadingsUseCraftsFormat(): void
    {
        preg_match_all('/^## (.+)$/m', file_get_contents($this->root() . '/CHANGELOG.md'), $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $h) {
            $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+(\.\d+)? - (\d{4}-\d{2}-\d{2}|Unreleased)$/', $h);
        }
    }

    public function testBuyerTextHasNoEmDashOrEmailAddress(): void
    {
        foreach (['README.md', 'CHANGELOG.md'] as $f) {
            $t = file_get_contents($this->root() . '/' . $f);
            $this->assertStringNotContainsString("\u{2014}", $t, $f);
            $this->assertDoesNotMatchRegularExpression('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $t, $f);
        }
    }

    public function testIconIsASquareSvg(): void
    {
        $svg = simplexml_load_file($this->root() . '/src/icon.svg');
        $this->assertNotFalse($svg);
        $box = array_map('floatval', preg_split('/\s+/', trim((string)$svg['viewBox'])));
        $this->assertSame($box[2], $box[3]);
    }

    public function testReadmeSaysAPasswordPageIsNotStrongSecurity(): void
    {
        $t = file_get_contents($this->root() . '/README.md');
        $this->assertStringContainsString('not strong security for secrets', $t);
    }

    public function testStoreTextHasOnePriceSectionAndNoEmDash(): void
    {
        $t = file_get_contents($this->root() . '/STORE.md');
        $this->assertSame(1, preg_match_all('/^## Price/m', $t));
        $this->assertSame(1, preg_match_all('/\b15 USD\b/', $t));
        $this->assertStringNotContainsString("\u{2014}", $t);
        $this->assertStringContainsString('not strong security for secrets', $t);
        preg_match_all('/screenshots\/([0-9a-z-]+\.png)/', $t, $m);
        $this->assertCount(4, array_unique($m[1]));
        foreach (array_unique($m[1]) as $f) {
            $this->assertFileExists($this->root() . '/screenshots/' . $f);
        }
    }

    public function testUtilityShowsRulesAndManageLinkToAdminsOnly(): void
    {
        $twig = file_get_contents($this->root() . '/src/templates/cp/_utility.twig');
        $this->assertStringContainsString('currentUser.admin', $twig);
        // Both the pattern and name list and the Manage passwords link sit behind the admin check.
        $this->assertMatchesRegularExpression("/pagelockAdmin and \(patterns\|length or named\|length\)/", $twig);
        $this->assertMatchesRegularExpression("/\{% if pagelockAdmin %\}\s*<p><a href=\"\{\{ url\('urgesta-page-lock'\) \}\}\"/", $twig);
    }

    public function testRulesControllerStaysAdminOnly(): void
    {
        $php = file_get_contents($this->root() . '/src/controllers/RulesController.php');
        $this->assertStringContainsString('requireAdmin(false)', $php);
    }
}
