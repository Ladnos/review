<?php

declare(strict_types=1);

require_once __DIR__.'/solution.php';

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SolutionTest extends TestCase
{
    #[TestWith(['', true])]
    #[TestWith(['fn(a[1], {b})', true])]
    #[TestWith(['([)]', false])]
    #[TestWith(['(', false])]
    #[TestWith([')(', false])]
    #[TestWith(['Привет (мир)', true])]
    public function test_brackets(string $text, bool $expected): void
    {
        $this->assertSame($expected, isBalanced($text));
    }
}
