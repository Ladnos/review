<?php

declare(strict_types=1);

final class NotFound extends RuntimeException {}

final class MethodNotAllowed extends RuntimeException
{
    /** @param list<string> $allowed */
    public function __construct(public readonly array $allowed)
    {
        parent::__construct('Method Not Allowed');
    }
}

final class Router
{
    public function add(string $method, string $path, callable $handler): void
    {
        throw new LogicException('todo');
    }

    public function dispatch(string $method, string $uri): mixed
    {
        throw new LogicException('todo');
    }
}
