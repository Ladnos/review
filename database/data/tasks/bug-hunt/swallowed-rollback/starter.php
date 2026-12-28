<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;

/** Возвращает false, если товара не хватило. */
function placeOrder(Connection $db, int $productId, int $qty): bool
{
    return $db->transaction(function () use ($db, $productId, $qty): bool {
        $db->table('orders')->insert(['product_id' => $productId, 'qty' => $qty]);

        try {
            $db->table('stock')->where('product_id', $productId)->decrement('qty', $qty);
        } catch (QueryException) {
            return false;
        }

        return true;
    });
}
