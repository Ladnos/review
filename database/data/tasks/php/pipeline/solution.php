<?php

declare(strict_types=1);

/** @param list<callable(mixed, callable): mixed> $middleware */
function pipeline(array $middleware, callable $handler): callable
{
    return array_reduce(
        array_reverse($middleware),
        fn (callable $next, callable $layer): callable => fn (mixed $request): mixed => $layer($request, $next),
        $handler,
    );
}
