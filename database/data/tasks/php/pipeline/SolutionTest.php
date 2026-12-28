<?php

declare(strict_types=1);

require_once __DIR__.'/solution.php';

final class SolutionTest extends PHPUnit\Framework\TestCase
{
    public function test_order(): void
    {
        $layer = fn (string $name): callable => fn (string $request, callable $next): string => "$name(".$next($request).')';

        $this->assertSame('a(b(X!))', pipeline([$layer('a'), $layer('b')], fn (string $r): string => $r.'!')('X'));
    }

    public function test_layer_can_stop_the_chain(): void
    {
        $handled = false;
        $deny = fn (string $request, callable $next): string => '403';
        $run = pipeline([$deny], function (string $request) use (&$handled): string {
            $handled = true;

            return '200';
        });

        $this->assertSame('403', $run('X'));
        $this->assertFalse($handled);
    }

    public function test_layer_can_change_request(): void
    {
        $upper = fn (string $request, callable $next): string => $next(strtoupper($request));

        $this->assertSame('ABC', pipeline([$upper], fn (string $r): string => $r)('abc'));
    }

    public function test_empty(): void
    {
        $this->assertSame('X', pipeline([], fn (string $r): string => $r)('X'));
    }
}
