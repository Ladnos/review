<?php

declare(strict_types=1);

final class Cart
{
    public function add(string $sku, int $priceInKopecks, int $quantity = 1): void
    {
        throw new LogicException('Напишите решение');
    }

    public function remove(string $sku): void
    {
        throw new LogicException('Напишите решение');
    }

    public function total(): int
    {
        throw new LogicException('Напишите решение');
    }

    public function quantityOf(string $sku): int
    {
        throw new LogicException('Напишите решение');
    }
}
