<?php

declare(strict_types=1);

/**
 * @param  array{stock: int, gift: bool, description: ?string}  $product
 * @param  array<string, mixed>  $input  только изменённые поля
 * @return array{stock: int, gift: bool, description: ?string}
 */
function applyChanges(array $product, array $input): array
{
    foreach (['stock', 'gift', 'description'] as $field) {
        if (! empty($input[$field])) {
            $product[$field] = $input[$field];
        }
    }

    return $product;
}
