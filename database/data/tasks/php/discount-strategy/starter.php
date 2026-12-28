<?php

declare(strict_types=1);

interface Discount
{
    public function amount(int $total): int;
}

final readonly class PercentDiscount implements Discount
{
    public function __construct(private int $percent) {}

    public function amount(int $total): int
    {
        throw new LogicException('todo');
    }
}

final readonly class FixedDiscount implements Discount
{
    public function __construct(private int $amount, private int $minTotal = 0) {}

    public function amount(int $total): int
    {
        throw new LogicException('todo');
    }
}

final readonly class DiscountCalculator
{
    public function __construct(Discount ...$discounts) {}

    public function total(int $total): int
    {
        throw new LogicException('todo');
    }
}
