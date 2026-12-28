<?php

declare(strict_types=1);

interface RateRepository
{
    public function find(string $currency): ?float;
}

interface Cache
{
    public function get(string $key): mixed;

    public function set(string $key, mixed $value, int $ttl): void;
}

final readonly class CachedRates implements RateRepository
{
    public function __construct(private RateRepository $rates, private Cache $cache) {}

    public function find(string $currency): ?float
    {
        throw new LogicException('todo');
    }
}
