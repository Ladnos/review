<?php

declare(strict_types=1);

use Illuminate\Contracts\Cache\Repository;

/** @param Closure(): float $fetch */
function rating(int $sellerId, Repository $cache, Closure $fetch): ?float
{
    try {
        return $cache->remember("rating:{$sellerId}", 3600, $fetch);
    } catch (RuntimeException) {
        // В проекте здесь будет запись в лог.
        return null;
    }
}
