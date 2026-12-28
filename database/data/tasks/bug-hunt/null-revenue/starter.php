<?php

declare(strict_types=1);

use Illuminate\Database\Connection;

/** Прибыль магазина в копейках. */
function profit(Connection $db, int $shopId): int
{
    return $db->table('ext_sales')
        ->where('shop_id', $shopId)
        ->selectRaw('SUM(amount - fee) AS profit')
        ->value('profit');
}
