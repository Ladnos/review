<?php

declare(strict_types=1);

/** @param list<array{name: string, active: bool}> $methods */
function deliveryMethodsJson(array $methods): string
{
    $active = array_filter($methods, fn (array $method): bool => $method['active']);

    return json_encode(array_values($active), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
