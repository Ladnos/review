<?php

declare(strict_types=1);

final class Query
{
    public static function table(string $table): self
    {
        throw new LogicException('todo');
    }

    public function where(string $column, string $operator, mixed $value): self
    {
        throw new LogicException('todo');
    }

    /** @param list<mixed> $values */
    public function whereIn(string $column, array $values): self
    {
        throw new LogicException('todo');
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        throw new LogicException('todo');
    }

    public function limit(int $limit): self
    {
        throw new LogicException('todo');
    }

    public function sql(): string
    {
        throw new LogicException('todo');
    }

    /** @return list<mixed> */
    public function bindings(): array
    {
        throw new LogicException('todo');
    }
}
