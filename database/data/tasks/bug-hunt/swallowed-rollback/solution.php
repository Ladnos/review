<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;

/** Возвращает false, если товара не хватило. */
function placeOrder(Connection $db, int $productId, int $qty): bool
{
    try {
        $db->transaction(function () use ($db, $productId, $qty): void {
            $db->table('orders')->insert(['product_id' => $productId, 'qty' => $qty]);
            $db->table('stock')->where('product_id', $productId)->decrement('qty', $qty);
        });
    } catch (QueryException) {
        // В проекте проверьте, что это именно нарушение CHECK, остальное бросайте дальше.
        return false;
    }

    return true;
}
