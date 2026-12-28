<?php

declare(strict_types=1);

/**
 * @param  list<array{name: string, price: int}>  $items
 * @return list<string>
 */
function receipt(array $items, int $percent): array
{
    foreach ($items as &$item) {
        $item['price'] = intdiv($item['price'] * (100 - $percent), 100);
    }

    $lines = [];
    foreach ($items as $item) {
        $lines[] = "{$item['name']}: {$item['price']}";
    }

    return $lines;
}
