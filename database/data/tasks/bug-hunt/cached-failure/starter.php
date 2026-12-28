<?php

declare(strict_types=1);

use Illuminate\Contracts\Cache\Repository;

/** @param Closure(): float $fetch */
function rating(int $sellerId, Repository $cache, Closure $fetch): ?float
{
    return $cache->remember("rating:{$sellerId}", 3600, function () use ($fetch): float {
        try {
            return $fetch();
        } catch (RuntimeException) {
            return 0.0;
        }
    });
}
