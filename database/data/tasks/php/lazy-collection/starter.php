<?php

declare(strict_types=1);

/** @implements IteratorAggregate<int, mixed> */
final readonly class Lazy implements IteratorAggregate
{
    /** @param Closure(): iterable<mixed> $source */
    private function __construct(private Closure $source) {}

    public static function from(Closure $source): self
    {
        return new self($source);
    }

    public function map(callable $callback): self
    {
        throw new LogicException('todo');
    }

    public function filter(callable $callback): self
    {
        throw new LogicException('todo');
    }

    public function take(int $limit): self
    {
        throw new LogicException('todo');
    }

    /** @return list<mixed> */
    public function all(): array
    {
        return iterator_to_array($this, false);
    }

    public function getIterator(): Generator
    {
        yield from ($this->source)();
    }
}
