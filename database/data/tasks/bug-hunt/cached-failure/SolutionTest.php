<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_failure_is_not_cached(): void
    {
        $cache = new Repository(new ArrayStore);

        $this->assertNull(rating(1, $cache, fn (): float => throw new RuntimeException('503')));
        $this->assertSame(4.8, rating(1, $cache, fn (): float => 4.8));
    }

    public function test_success_is_cached(): void
    {
        $cache = new Repository(new ArrayStore);
        rating(1, $cache, fn (): float => 4.8);

        $this->assertSame(4.8, rating(1, $cache, fn (): float => throw new RuntimeException('503')));
    }
}
