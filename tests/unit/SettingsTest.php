<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\models\Settings;

class SettingsTest extends TestCase
{
    public function testDefaultsAreValid(): void
    {
        $s = new Settings();
        $this->assertTrue($s->validate());
        $this->assertSame(12, $s->cookieHours);
        $this->assertSame(5, $s->maxTries);
    }

    public function testOutOfRangeValuesAreRefused(): void
    {
        foreach (['cookieHours' => 0, 'maxTries' => 0, 'blockMinutes' => 0, 'cookieHours ' => 721] as $k => $v) {
            $s = new Settings();
            $attr = trim($k);
            $s->$attr = $v;
            $this->assertFalse($s->validate(), "$attr=$v");
        }
    }
}
