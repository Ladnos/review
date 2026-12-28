<?php

declare(strict_types=1);

final class SlidingWindow
{
    /** @param Closure(): float $clock */
    public function __construct(
        private readonly int $limit,
        private readonly int $seconds,
        private readonly Closure $clock,
    ) {}

    public function attempt(string $key): bool
    {
        throw new LogicException('todo');
    }

    public function retryAfter(string $key): float
    {
        throw new LogicException('todo');
    }
}
