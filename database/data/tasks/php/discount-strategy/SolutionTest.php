<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_best_discount_wins(): void
    {
        $calculator = new DiscountCalculator(new PercentDiscount(10), new FixedDiscount(50_000, minTotal: 300_000));

        $this->assertSame(180_000, $calculator->total(200_000));
        $this->assertSame(250_000, $calculator->total(300_000));
        $this->assertSame(900_000, $calculator->total(1_000_000));
    }

    public function test_total_never_goes_below_zero(): void
    {
        $this->assertSame(0, (new DiscountCalculator(new FixedDiscount(500)))->total(100));
    }

    public function test_no_discounts_and_rounding(): void
    {
        $this->assertSame(999, (new DiscountCalculator)->total(999));
        $this->assertSame(900, (new DiscountCalculator(new PercentDiscount(10)))->total(999));
    }

    public function test_new_discount_needs_no_changes(): void
    {
        $evenTotal = new class implements Discount
        {
            public function amount(int $total): int
            {
                return $total % 2 === 0 ? 1 : 0;
            }
        };

        $this->assertSame(99, (new DiscountCalculator($evenTotal))->total(100));
    }

    public function test_invalid_percent(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PercentDiscount(101);
    }
}
