<?php

declare(strict_types=1);

/**
 * @param  list<array{name: string, price: int}>  $items
 * @return list<string>
 */
function receipt(array $items, int $percent): array
{
    return array_map(function (array $item) use ($percent): string {
        $price = intdiv($item['price'] * (100 - $percent), 100);

        return "{$item['name']}: {$price}";
    }, $items);
}
