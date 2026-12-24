<?php

namespace urgesta\pagelock\tests\unit;

use urgesta\pagelock\services\EntryPassword;
use urgesta\pagelock\services\Passwords;
use urgesta\pagelock\services\Rules;

class EntryPasswordTest extends DbTestCase
{
    private function rules(): Rules
    {
        $r = new Rules();
        $r->connection = $this->db;

        return $r;
    }

    public function testANewPasswordLocksTheEntryAndStoresOnlyAHash(): void
    {
        $rules = $this->rules();
        $this->assertSame(EntryPassword::SET, EntryPassword::apply($rules, 7, ['password' => 'open-sesame']));
        $rule = $rules->all()[0];
        $this->assertSame('entry', $rule['scope']);
        $this->assertSame('7', $rule['target']);
        $this->assertTrue(Passwords::verify('open-sesame', $rule['passwordHash']));
        $this->assertStringNotContainsString('open-sesame', json_encode($this->db->createCommand('SELECT * FROM pagelock_rules')->queryAll()));
    }

    public function testAnEmptyBoxKeepsTheCurrentPassword(): void
    {
        $rules = $this->rules();
        EntryPassword::apply($rules, 7, ['password' => 'first-pass']);
        $this->assertSame(EntryPassword::NONE, EntryPassword::apply($rules, 7, ['password' => '']));
        $this->assertSame(EntryPassword::NONE, EntryPassword::apply($rules, 7, null));
        $this->assertTrue(Passwords::verify('first-pass', $rules->all()[0]['passwordHash']));
    }

    public function testATypedPasswordChangesIt(): void
    {
        $rules = $this->rules();
        EntryPassword::apply($rules, 7, ['password' => 'first-pass']);
        EntryPassword::apply($rules, 7, ['password' => 'second-pass']);
        $this->assertCount(1, $rules->all());
        $this->assertTrue(Passwords::verify('second-pass', $rules->all()[0]['passwordHash']));
    }

    public function testRemoveOpensTheEntryAgain(): void
    {
        $rules = $this->rules();
        EntryPassword::apply($rules, 7, ['password' => 'first-pass']);
        EntryPassword::apply($rules, 8, ['password' => 'other-pass']);
        $this->assertSame(EntryPassword::REMOVED, EntryPassword::apply($rules, 7, ['password' => '', 'remove' => '1']));
        $this->assertFalse($rules->hasTarget('entry', '7'));
        $this->assertTrue($rules->hasTarget('entry', '8'), 'Other entries keep their password');
        $this->assertSame(EntryPassword::NONE, EntryPassword::apply($rules, 7, ['remove' => '1']));
    }

    public function testATypedPasswordWinsOverRemove(): void
    {
        $rules = $this->rules();
        $this->assertSame(EntryPassword::SET, EntryPassword::apply($rules, 7, ['password' => 'new-pass', 'remove' => '1']));
        $this->assertTrue($rules->hasTarget('entry', '7'));
    }

    public function testShortPasswordIsReportedBeforeSaving(): void
    {
        $this->assertNotNull(EntryPassword::validate(['password' => 'abc']));
        $this->assertNull(EntryPassword::validate(['password' => 'abcd']));
        $this->assertNull(EntryPassword::validate(['password' => '']));
        $this->assertNull(EntryPassword::validate(null));
    }

    public function testRulesHasTargetAndRemoveByTarget(): void
    {
        $rules = $this->rules();
        $rules->save('section', 'news', 'pass-word');
        $this->assertTrue($rules->hasTarget('section', 'news'));
        $this->assertFalse($rules->hasTarget('entry', 'news'));
        $this->assertTrue($rules->removeByTarget('section', 'news'));
        $this->assertFalse($rules->removeByTarget('section', 'news'));
    }
}
