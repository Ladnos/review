<?php

declare(strict_types=1);

final class Container
{
    public function bind(string $id, string|Closure $concrete): void
    {
        throw new LogicException('todo');
    }

    public function singleton(string $id, string|Closure $concrete): void
    {
        throw new LogicException('todo');
    }

    public function get(string $id): object
    {
        throw new LogicException('todo');
    }
}
