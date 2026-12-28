<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_kopecks_are_exact(): void
    {
        for ($kopecks = 0; $kopecks <= 20000; $kopecks++) {
            $price = sprintf('%d.%02d', intdiv($kopecks, 100), $kopecks % 100);
            $this->assertSame($kopecks, toKopecks($price), $price);
        }
    }

    public function test_short_forms(): void
    {
        $this->assertSame(2000, toKopecks('20'));
        $this->assertSame(50, toKopecks('0.5'));
    }
}
