<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_each_author_has_own_stats(): void
    {
        $cache = new Repository(new ArrayStore);
        $load = fn (?int $id): int => (int) $id * 100;

        $this->assertSame(100, authorStats(new Author(1), $cache, $load));
        $this->assertSame(200, authorStats(new Author(2), $cache, $load));
    }

    public function test_second_call_uses_cache(): void
    {
        $cache = new Repository(new ArrayStore);
        $calls = 0;
        $load = function (?int $id) use (&$calls): int {
            return ++$calls;
        };

        authorStats(new Author(1), $cache, $load);
        authorStats(new Author(1), $cache, $load);
        $this->assertSame(1, $calls);
    }
}
