<?php

namespace urgesta\pagelock\tests\unit;

use urgesta\pagelock\services\Passwords;
use urgesta\pagelock\services\Rules;

class RulesTest extends DbTestCase
{
    private function rules(): Rules
    {
        $r = new Rules();
        $r->connection = $this->db;

        return $r;
    }

    public function testSaveStoresAHashNotThePassword(): void
    {
        $id = $this->rules()->save('entry', '42', 'my-secret-word');
        $row = $this->rules()->find($id);
        $this->assertSame('entry', $row['scope']);
        $this->assertSame('42', $row['target']);
        $this->assertTrue(Passwords::verify('my-secret-word', $row['passwordHash']));
        $dump = json_encode($this->db->createCommand('SELECT * FROM pagelock_rules')->queryAll());
        $this->assertStringNotContainsString('my-secret-word', $dump);
    }

    public function testSavingTheSameTargetChangesThePassword(): void
    {
        $a = $this->rules()->save('section', 'news', 'first-pass');
        $b = $this->rules()->save('section', 'news', 'second-pass');
        $this->assertSame($a, $b);
        $this->assertCount(1, $this->rules()->all());
        $this->assertTrue(Passwords::verify('second-pass', $this->rules()->find($a)['passwordHash']));
        $this->assertFalse(Passwords::verify('first-pass', $this->rules()->find($a)['passwordHash']));
    }

    public function testPatternIsStoredWithoutOuterSlashes(): void
    {
        $id = $this->rules()->save('pattern', '/members/*/', 'pass-word');
        $this->assertSame('members/*', $this->rules()->find($id)['target']);
    }

    public function testBadInputIsRefused(): void
    {
        foreach ([['nope', 'x', 'pass-word'], ['entry', 'abc', 'pass-word'], ['section', '', 'pass-word'], ['section', 'news', 'abc']] as $args) {
            try {
                $this->rules()->save(...$args);
                $this->fail('Expected refusal for ' . implode(',', $args));
            } catch (\InvalidArgumentException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        $this->assertCount(0, $this->rules()->all());
    }

    public function testRemove(): void
    {
        $id = $this->rules()->save('named', 'team', 'pass-word');
        $this->assertTrue($this->rules()->remove($id));
        $this->assertFalse($this->rules()->remove($id));
        $this->assertNull($this->rules()->find($id));
    }
}
