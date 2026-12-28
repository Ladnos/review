<?php

declare(strict_types=1);

final class SlidingWindow
{
    /** @var array<string, list<float>> */
    private array $hits = [];

    /** @param Closure(): float $clock */
    public function __construct(
        private readonly int $limit,
        private readonly int $seconds,
        private readonly Closure $clock,
    ) {}

    public function attempt(string $key): bool
    {
        if ($this->retryAfter($key) > 0) {
            return false;
        }

        $this->hits[$key][] = ($this->clock)();

        return true;
    }

    public function retryAfter(string $key): float
    {
        $now = ($this->clock)();
        $this->hits[$key] = array_values(array_filter(
            $this->hits[$key] ?? [],
            fn (float $hit): bool => $hit > $now - $this->seconds,
        ));

        return count($this->hits[$key]) < $this->limit ? 0.0 : $this->hits[$key][0] + $this->seconds - $now;
    }
}
