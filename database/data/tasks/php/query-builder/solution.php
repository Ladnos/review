<?php

declare(strict_types=1);

final class Query
{
    private const OPERATORS = ['=', '<>', '<', '<=', '>', '>=', 'LIKE'];

    /** @var list<string> */
    private array $conditions = [];

    /** @var list<mixed> */
    private array $bindings = [];

    /** @var list<string> */
    private array $orders = [];

    private ?int $limit = null;

    private function __construct(private readonly string $table) {}

    public static function table(string $table): self
    {
        return new self(self::identifier($table));
    }

    public function where(string $column, string $operator, mixed $value): self
    {
        if (! in_array(strtoupper($operator), self::OPERATORS, true)) {
            throw new InvalidArgumentException("Неизвестный оператор: {$operator}");
        }

        return $this->withCondition(self::identifier($column).' '.strtoupper($operator).' ?', [$value]);
    }

    /** @param list<mixed> $values */
    public function whereIn(string $column, array $values): self
    {
        $column = self::identifier($column);

        return $values === []
            ? $this->withCondition('1 = 0', [])
            : $this->withCondition($column.' IN ('.implode(', ', array_fill(0, count($values), '?')).')', array_values($values));
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $direction = strtoupper($direction);
        if (! in_array($direction, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException("Неизвестное направление: {$direction}");
        }

        $query = clone $this;
        $query->orders[] = self::identifier($column).' '.$direction;

        return $query;
    }

    public function limit(int $limit): self
    {
        $query = clone $this;
        $query->limit = max(0, $limit);

        return $query;
    }

    public function sql(): string
    {
        return "SELECT * FROM {$this->table}"
            .($this->conditions === [] ? '' : ' WHERE '.implode(' AND ', $this->conditions))
            .($this->orders === [] ? '' : ' ORDER BY '.implode(', ', $this->orders))
            .($this->limit === null ? '' : " LIMIT {$this->limit}");
    }

    /** @return list<mixed> */
    public function bindings(): array
    {
        return $this->bindings;
    }

    /** @param list<mixed> $bindings */
    private function withCondition(string $condition, array $bindings): self
    {
        $query = clone $this;
        $query->conditions[] = $condition;
        $query->bindings = [...$this->bindings, ...$bindings];

        return $query;
    }

    private static function identifier(string $name): string
    {
        if (! preg_match('/^[a-z_][a-z0-9_]*$/iD', $name)) {
            throw new InvalidArgumentException("Недопустимое имя: {$name}");
        }

        return '"'.$name.'"';
    }
}
