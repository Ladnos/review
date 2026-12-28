<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_creation_date_does_not_move(): void
    {
        $type = (string) (new ReflectionProperty(Order::class, 'createdAt'))->getType();
        $order = new Order($type === DateTime::class ? new DateTime('2026-03-01') : new DateTimeImmutable('2026-03-01'));

        $this->assertSame('2026-03-04', $order->deliveryDate()->format('Y-m-d'));
        $this->assertSame('2026-03-04', $order->deliveryDate()->format('Y-m-d'));
        $this->assertSame('2026-03-01', $order->createdAt->format('Y-m-d'));
    }
}
