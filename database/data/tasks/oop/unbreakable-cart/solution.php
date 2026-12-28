<?php

declare(strict_types=1);

final class Cart
{
    private const int MAX_PER_PRODUCT = 10;

    private const int MAX_PRODUCTS = 50;

    /** @var array<string, array{price: int, quantity: int}> */
    private array $lines = [];

    public function add(string $sku, int $priceInKopecks, int $quantity = 1): void
    {
        if ($quantity < 1 || $priceInKopecks < 0) {
            throw new DomainException('Количество должно быть не меньше 1, а цена — не меньше 0');
        }

        $line = $this->lines[$sku] ?? null;
        if ($line === null && count($this->lines) >= self::MAX_PRODUCTS) {
            throw new DomainException('Слишком много разных товаров');
        }
        if ($line !== null && $line['price'] !== $priceInKopecks) {
            throw new DomainException('Цена товара изменилась');
        }

        $newQuantity = ($line['quantity'] ?? 0) + $quantity;
        if ($newQuantity > self::MAX_PER_PRODUCT) {
            throw new DomainException('Не больше '.self::MAX_PER_PRODUCT.' штук одного товара');
        }

        $this->lines[$sku] = ['price' => $priceInKopecks, 'quantity' => $newQuantity];
    }

    public function remove(string $sku): void
    {
        unset($this->lines[$sku]);
    }

    public function total(): int
    {
        return array_sum(array_map(fn (array $line): int => $line['price'] * $line['quantity'], $this->lines));
    }

    public function quantityOf(string $sku): int
    {
        return $this->lines[$sku]['quantity'] ?? 0;
    }
}
