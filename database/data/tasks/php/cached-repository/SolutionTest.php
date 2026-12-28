<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class ArrayCache implements Cache
{
    public int $now = 0;

    /** @var array<string, array{0: mixed, 1: int}> */
    private array $items = [];

    public function get(string $key): mixed
    {
        [$value, $expires] = $this->items[$key] ?? [null, 0];

        return $this->now < $expires ? $value : null;
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        $this->items[$key] = [$value, $this->now + $ttl];
    }
}

final class FakeRates implements RateRepository
{
    public int $calls = 0;

    public bool $broken = false;

    public function find(string $currency): ?float
    {
        $this->calls++;
        if ($this->broken) {
            throw new RuntimeException('Источник недоступен');
        }

        return ['USD' => 90.5][$currency] ?? null;
    }
}

final class SolutionTest extends TestCase
{
    private FakeRates $source;

    private ArrayCache $cache;

    private RateRepository $rates;

    protected function setUp(): void
    {
        $this->source = new FakeRates;
        $this->cache = new ArrayCache;
        $this->rates = new CachedRates($this->source, $this->cache);
    }

    public function test_second_call_uses_cache(): void
    {
        $this->assertSame(90.5, $this->rates->find('USD'));
        $this->assertSame(90.5, $this->rates->find('USD'));
        $this->assertSame(1, $this->source->calls);

        $this->cache->now = 3600;
        $this->rates->find('USD');
        $this->assertSame(2, $this->source->calls);
    }

    public function test_missing_rate_is_cached_for_a_minute(): void
    {
        $this->assertNull($this->rates->find('XXX'));
        $this->assertNull($this->rates->find('XXX'));
        $this->assertSame(1, $this->source->calls);

        $this->cache->now = 60;
        $this->rates->find('XXX');
        $this->assertSame(2, $this->source->calls);
    }

    public function test_returns_stale_value_when_source_is_down(): void
    {
        $this->rates->find('USD');
        $this->source->broken = true;
        $this->cache->now = 4000;

        $this->assertSame(90.5, $this->rates->find('USD'));
    }

    public function test_rethrows_without_stale_value(): void
    {
        $this->source->broken = true;
        $this->expectExceptionMessage('Источник недоступен');
        $this->rates->find('USD');
    }
}
