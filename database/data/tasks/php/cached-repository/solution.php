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
    private const TTL = 3600;

    private const MISSING_TTL = 60;

    private const STALE_TTL = 86400;

    public function __construct(private RateRepository $rates, private Cache $cache) {}

    public function find(string $currency): ?float
    {
        $cached = $this->cache->get("rate:{$currency}");
        if ($cached !== null) {
            return $cached['value'];
        }

        try {
            $rate = $this->rates->find($currency);
        } catch (Throwable $e) {
            $stale = $this->cache->get("rate:stale:{$currency}") ?? throw $e;

            return $stale['value'];
        }

        $this->cache->set("rate:{$currency}", ['value' => $rate], $rate === null ? self::MISSING_TTL : self::TTL);
        if ($rate !== null) {
            $this->cache->set("rate:stale:{$currency}", ['value' => $rate], self::STALE_TTL);
        }

        return $rate;
    }
}
