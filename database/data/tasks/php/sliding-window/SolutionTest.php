<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    private float $now = 1000.0;

    private function limiter(): SlidingWindow
    {
        return new SlidingWindow(limit: 2, seconds: 60, clock: fn (): float => $this->now);
    }

    public function test_window_slides(): void
    {
        $limiter = $this->limiter();
        $this->assertTrue($limiter->attempt('a'));
        $this->now += 50;
        $this->assertTrue($limiter->attempt('a'));
        $this->assertFalse($limiter->attempt('a'));
        $this->assertSame(10.0, $limiter->retryAfter('a'));

        $this->now += 10;
        $this->assertSame(0.0, $limiter->retryAfter('a'));
        $this->assertTrue($limiter->attempt('a'));
        $this->assertFalse($limiter->attempt('a'));
    }

    public function test_rejected_attempts_are_free(): void
    {
        $limiter = $this->limiter();
        $limiter->attempt('a');
        $limiter->attempt('a');
        $this->now += 59;
        $this->assertFalse($limiter->attempt('a'));
        $this->now += 1;
        $this->assertTrue($limiter->attempt('a'));
        $this->assertTrue($limiter->attempt('a'));
    }

    public function test_keys_are_independent(): void
    {
        $limiter = $this->limiter();
        $limiter->attempt('a');
        $limiter->attempt('a');

        $this->assertTrue($limiter->attempt('b'));
    }
}
