<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Pool;

/** @return array{rating: mixed, risk: mixed} */
function externalData(Factory $http, int $id): array
{
    $responses = $http->pool(fn (Pool $pool) => [
        $pool->as('rating')->timeout(2)->get("https://rating.test/sellers/{$id}"),
        $pool->as('risk')->timeout(2)->get("https://risk.test/sellers/{$id}"),
    ]);

    return [
        'rating' => $responses['rating']->successful() ? $responses['rating']->json('score') : null,
        'risk' => $responses['risk']->successful() ? $responses['risk']->json('level') : null,
    ];
}
