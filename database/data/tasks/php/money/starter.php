<?php

declare(strict_types=1);

final readonly class Money
{
    public function __construct(public int $amount, public string $currency) {}

    public function add(Money $other): Money
    {
        throw new LogicException('todo');
    }

    public function equals(Money $other): bool
    {
        throw new LogicException('todo');
    }

    /** @return list<Money> */
    public function allocate(int $parts): array
    {
        throw new LogicException('todo');
    }
}
