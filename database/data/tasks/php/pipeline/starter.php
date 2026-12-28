<?php

declare(strict_types=1);

/** @param list<callable(mixed, callable): mixed> $middleware */
function pipeline(array $middleware, callable $handler): callable
{
    throw new LogicException('todo');
}
