<?php

declare(strict_types=1);

require_once __DIR__.'/solution.php';

final class SolutionTest extends PHPUnit\Framework\TestCase
{
    public function test_add_returns_new_object(): void
    {
        $price = new Money(1000, 'RUB');
        $sum = $price->add(new Money(250, 'RUB'));

        $this->assertSame(1250, $sum->amount);
        $this->assertSame(1000, $price->amount);
        $this->assertTrue($price->equals(new Money(1000, 'RUB')));
        $this->assertFalse($price->equals(new Money(1000, 'USD')));
    }

    public function test_allocate_keeps_every_kopeck(): void
    {
        $amounts = fn (int $sum, int $parts): array => array_map(fn (Money $m): int => $m->amount, (new Money($sum, 'RUB'))->allocate($parts));

        $this->assertSame([334, 333, 333], $amounts(1000, 3));
        $this->assertSame([1, 1, 0, 0], $amounts(2, 4));
    }

    public function test_different_currencies(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Money(1, 'RUB'))->add(new Money(1, 'USD'));
    }

    public function test_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Money(-1, 'RUB');
    }

    public function test_zero_parts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Money(1, 'RUB'))->allocate(0);
    }
}
