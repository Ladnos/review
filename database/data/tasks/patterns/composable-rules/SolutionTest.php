<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_nested_rules(): void
    {
        $rule = new AllOf(
            new AnyOf(new Check('birthday', true), new Check('vip', true)),
            new Not(new Check('wholesale', true)),
            new AtLeast('total', 3000),
        );

        $this->assertTrue($rule->isSatisfiedBy(['vip' => true, 'total' => 3000]));
        $this->assertFalse($rule->isSatisfiedBy(['vip' => true, 'total' => 2999]));
        $this->assertFalse($rule->isSatisfiedBy(['vip' => true, 'total' => 5000, 'wholesale' => true]));
        $this->assertFalse($rule->isSatisfiedBy(['total' => 5000]));
    }

    public function test_missing_key_and_strict_comparison(): void
    {
        $this->assertFalse((new Check('vip', true))->isSatisfiedBy([]));
        $this->assertFalse((new Check('vip', true))->isSatisfiedBy(['vip' => 1]));
        $this->assertTrue((new Check('manager', null))->isSatisfiedBy(['manager' => null]));
        $this->assertFalse((new Check('manager', null))->isSatisfiedBy([]));
        $this->assertFalse((new AtLeast('total', 0))->isSatisfiedBy([]));
    }

    public function test_empty_groups(): void
    {
        $this->assertTrue((new AllOf)->isSatisfiedBy([]));
        $this->assertFalse((new AnyOf)->isSatisfiedBy([]));
    }
}
