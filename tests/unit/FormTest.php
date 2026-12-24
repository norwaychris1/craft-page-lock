<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFunction;
use urgesta\pagelock\controllers\RulesController;
use urgesta\pagelock\services\Messages;

class FormTest extends TestCase
{
    private function render(array $vars): string
    {
        $dir = dirname(__DIR__, 2) . '/src/templates';
        $twig = new Environment(new ArrayLoader(['form' => file_get_contents($dir . '/_form.twig')]), ['autoescape' => 'html']);
        $twig->addFunction(new TwigFunction('csrfInput', fn() => '<input type="hidden" name="CRAFT_CSRF_TOKEN" value="t">', ['is_safe' => ['html']]));

        return $twig->render('form', $vars + ['actionUrl' => '/actions/urgesta-page-lock/unlock/submit', 'ruleId' => 3, 'returnUrl' => '/members/', 'error' => null]);
    }

    public function testTheFormHasALabelledPasswordFieldThatTakesFocus(): void
    {
        $html = $this->render([]);
        $this->assertStringContainsString('<label for="pagelock-password">', $html);
        $this->assertStringContainsString('id="pagelock-password"', $html);
        $this->assertStringContainsString('autofocus', $html);
        $this->assertStringContainsString('autocomplete="current-password"', $html);
        $this->assertStringContainsString('type="password"', $html);
        $this->assertStringContainsString('CRAFT_CSRF_TOKEN', $html);
        $this->assertStringContainsString('name="ruleId" value="3"', $html);
        $this->assertStringNotContainsString('role="alert"', $html);
        $this->assertStringNotContainsString('aria-invalid', $html);
    }

    public function testAnErrorIsAnnouncedAndTiedToTheField(): void
    {
        $html = $this->render(['error' => Messages::WRONG]);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('id="pagelock-error"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="pagelock-error"', $html);
        $this->assertStringContainsString(Messages::WRONG, $html);
    }

    public function testErrorTextIsEscaped(): void
    {
        $html = $this->render(['error' => '<script>alert(1)</script>']);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function testReturnAddressIsEscaped(): void
    {
        $html = $this->render(['returnUrl' => '/a"><script>x</script>']);
        $this->assertStringNotContainsString('<script>x', $html);
    }

    public function testNoBrowserOnlyRequiredAttributeSoTheServerGivesTheMessage(): void
    {
        $this->assertStringNotContainsString(' required', $this->render([]));
    }

    public function testMessagesArePlainSentences(): void
    {
        foreach ([Messages::WRONG, Messages::EMPTY, Messages::tooMany(10)] as $m) {
            $this->assertMatchesRegularExpression('/^[A-Z].*\.$/', $m);
            $this->assertStringNotContainsString("\u{2014}", $m);
        }
        $this->assertStringContainsString('10 minutes', Messages::tooMany(10));
        $this->assertStringContainsString('1 minute ', Messages::tooMany(1));
        $this->assertStringContainsString('1 minute ', Messages::tooMany(0));
    }

    public function testTheLockPageStylesAVisibleFocusRing(): void
    {
        $lock = file_get_contents(dirname(__DIR__, 2) . '/src/templates/lock.twig');
        $this->assertStringContainsString(':focus-visible', $lock);
        $this->assertStringContainsString('noindex', $lock);
    }

    public function testTheAddFormPicksTheBoxThatBelongsToTheScope(): void
    {
        $posted = ['section' => 'news', 'pattern' => ' members/* ', 'name' => 'team'];
        $this->assertSame('news', RulesController::targetFor('section', $posted));
        $this->assertSame('members/*', RulesController::targetFor('pattern', $posted));
        $this->assertSame('team', RulesController::targetFor('named', $posted));
        $this->assertSame('', RulesController::targetFor('entry', $posted));
        $this->assertSame('', RulesController::targetFor('pattern', []));
    }

    public function testTheAddFormBoxesHaveDifferentNames(): void
    {
        $t = file_get_contents(dirname(__DIR__, 2) . '/src/templates/cp/rules.twig');
        preg_match_all("/name: '([a-z]+)'/", $t, $m);
        $names = $m[1];
        $this->assertSame($names, array_values(array_unique($names)), 'Two boxes with one name would send the empty one last');
    }
}
