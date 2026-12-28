<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;

/** @return array{rating: mixed, risk: mixed} */
function externalData(Factory $http, int $id): array
{
    $responses = $http->pool(fn (Pool $pool) => [
        $pool->as('rating')->timeout(2)->get("https://rating.test/sellers/{$id}"),
        $pool->as('risk')->timeout(2)->get("https://risk.test/sellers/{$id}"),
    ]);

    $field = fn (mixed $response, string $name): mixed => $response instanceof Response && $response->successful()
        ? $response->json($name)
        : null;

    return ['rating' => $field($responses['rating'], 'score'), 'risk' => $field($responses['risk'], 'level')];
}
