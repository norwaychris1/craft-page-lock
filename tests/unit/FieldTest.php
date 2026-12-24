<?php

namespace urgesta\pagelock\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\pagelock\fields\PagePassword;

class FieldTest extends TestCase
{
    public function testTheFieldStoresNothingInTheEntry(): void
    {
        $this->assertNull(PagePassword::dbType());
        $field = (new \ReflectionClass(PagePassword::class))->newInstanceWithoutConstructor();
        $this->assertNull($field->serializeValue(['password' => 'secret-word'], null));
        $this->assertNull($field->normalizeValue('not an array', null));
        $this->assertSame(['password' => 'x'], $field->normalizeValue(['password' => 'x'], null));
    }

    public function testTheValidationRuleUsesCraftsFormatAndDoesNotSkipEmptyValues(): void
    {
        // Craft refuses a closure here ("Invalid validation rule for custom field"), found on the scratch install.
        $field = (new \ReflectionClass(PagePassword::class))->newInstanceWithoutConstructor();
        $rules = $field->getElementValidationRules();
        $this->assertSame('validatePassword', $rules[0][0]);
        $this->assertFalse($rules[0]['skipOnEmpty']);
        $this->assertTrue($field->hasMethod('validatePassword'));
    }
}
