<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/** @return list<string> номера счетов */
function searchInvoices(Connection $db, int $userId, string $term): array
{
    return $db->table('invoices')
        ->where('user_id', $userId)
        ->where(fn (Builder $query) => $query
            ->where('number', 'like', "%{$term}%")
            ->orWhere('company', 'like', "%{$term}%"))
        ->orderBy('id')
        ->pluck('number')
        ->all();
}
