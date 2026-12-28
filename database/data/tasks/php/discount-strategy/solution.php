<?php

declare(strict_types=1);

interface Discount
{
    public function amount(int $total): int;
}

final readonly class PercentDiscount implements Discount
{
    public function __construct(private int $percent)
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException('Процент должен быть от 0 до 100');
        }
    }

    public function amount(int $total): int
    {
        return intdiv($total * $this->percent, 100);
    }
}

final readonly class FixedDiscount implements Discount
{
    public function __construct(private int $amount, private int $minTotal = 0) {}

    public function amount(int $total): int
    {
        return $total >= $this->minTotal ? $this->amount : 0;
    }
}

final readonly class DiscountCalculator
{
    /** @var array<Discount> */
    private array $discounts;

    public function __construct(Discount ...$discounts)
    {
        $this->discounts = $discounts;
    }

    public function total(int $total): int
    {
        $amounts = array_map(fn (Discount $discount): int => $discount->amount($total), $this->discounts);

        return $total - min($total, max([0, ...array_values($amounts)]));
    }
}
