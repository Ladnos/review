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
        return new self(function () use ($callback): Generator {
            foreach ($this as $item) {
                yield $callback($item);
            }
        });
    }

    public function filter(callable $callback): self
    {
        return new self(function () use ($callback): Generator {
            foreach ($this as $item) {
                if ($callback($item)) {
                    yield $item;
                }
            }
        });
    }

    public function take(int $limit): self
    {
        return new self(function () use ($limit): Generator {
            if ($limit < 1) {
                return;
            }
            $taken = 0;
            foreach ($this as $item) {
                yield $item;
                if (++$taken >= $limit) {
                    return;
                }
            }
        });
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
