<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;

/** @param Closure(string): void $send */
function sendPending(Connection $db, Closure $send): void
{
    $db->table('subscribers')->where('notified', false)->orderBy('id')->chunk(2, function (Collection $rows) use ($db, $send): void {
        foreach ($rows as $row) {
            $send($row->email);
            $db->table('subscribers')->where('id', $row->id)->update(['notified' => true]);
        }
    });
}
