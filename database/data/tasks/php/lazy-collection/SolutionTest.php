<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    private int $read = 0;

    private function numbers(): Lazy
    {
        return Lazy::from(function (): Generator {
            for ($number = 1; ; $number++) {
                $this->read++;
                yield $number;
            }
        });
    }

    public function test_chain_on_infinite_source(): void
    {
        $result = $this->numbers()->filter(fn (int $n): bool => $n % 3 === 0)->map(fn (int $n): int => $n * 10)->take(3);

        $this->assertSame(0, $this->read, 'До запроса результата источник не читают');
        $this->assertSame([30, 60, 90], $result->all());
        $this->assertSame(9, $this->read, 'Прочитан лишний элемент');
    }

    public function test_can_be_iterated_twice(): void
    {
        $lazy = $this->numbers()->take(2);

        $this->assertSame([1, 2], $lazy->all());
        $this->assertSame([1, 2], $lazy->all());
    }

    public function test_take_zero_and_more_than_available(): void
    {
        $this->assertSame([], $this->numbers()->take(0)->all());
        $this->assertSame(0, $this->read);
        $this->assertSame([5], Lazy::from(fn (): array => [5])->take(10)->all());
    }
}
