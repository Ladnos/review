<?php

declare(strict_types=1);

use Illuminate\Database\Connection;

/** @return list<string> номера счетов */
function searchInvoices(Connection $db, int $userId, string $term): array
{
    return $db->table('invoices')
        ->where('user_id', $userId)
        ->where('number', 'like', "%{$term}%")
        ->orWhere('company', 'like', "%{$term}%")
        ->orderBy('id')
        ->pluck('number')
        ->all();
}
