<?php

declare(strict_types=1);

use Illuminate\Contracts\Cache\Repository;

final readonly class Author
{
    public function __construct(public int $id) {}
}

/** @param Closure(?int): int $loadStats */
function authorStats(Author $author, Repository $cache, Closure $loadStats): int
{
    return $cache->remember("author_stats_{$id}", 300, function () use ($id, $loadStats) {
        return $loadStats($id);
    });
}
