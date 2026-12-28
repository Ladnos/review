<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_unknown_code_gives_nothing(): void
    {
        $this->assertSame(0, discountFor('0E99', ['0E12' => 50]));
        $this->assertSame(0, discountFor('1E2', ['100' => 30]));
    }

    public function test_known_codes_work(): void
    {
        $this->assertSame(50, discountFor('0E12', ['0E12' => 50]));
        $this->assertSame(30, discountFor('100', ['100' => 30]));
    }
}
