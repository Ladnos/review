<?php

declare(strict_types=1);

use Illuminate\Database\Connection;

/** Прибыль магазина в копейках. */
function profit(Connection $db, int $shopId): int
{
    return (int) $db->table('ext_sales')
        ->where('shop_id', $shopId)
        ->selectRaw('COALESCE(SUM(amount - COALESCE(fee, 0)), 0) AS profit')
        ->value('profit');
}
