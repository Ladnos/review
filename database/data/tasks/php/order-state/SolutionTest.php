<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_happy_path(): void
    {
        $order = new Order;
        foreach (['paid', 'shipped', 'delivered'] as $status) {
            $order->moveTo(OrderStatus::from($status));
        }

        $this->assertSame(OrderStatus::Delivered, $order->status());
        $this->assertTrue($order->status()->isFinal());
        $this->assertSame(['new', 'paid', 'shipped', 'delivered'], array_column($order->history(), 'value'));
    }

    public function test_invalid_move_keeps_status(): void
    {
        $order = new Order;
        try {
            $order->moveTo(OrderStatus::Delivered);
            $this->fail('Ожидалось исключение');
        } catch (DomainException) {
            $this->assertSame(OrderStatus::New, $order->status());
        }
    }

    public function test_all_transitions(): void
    {
        $allowed = [];
        foreach (OrderStatus::cases() as $from) {
            foreach (OrderStatus::cases() as $to) {
                if ($from->canMoveTo($to)) {
                    $allowed[] = "{$from->value}-{$to->value}";
                }
            }
        }

        $this->assertEqualsCanonicalizing(['new-paid', 'new-cancelled', 'paid-shipped', 'paid-cancelled', 'shipped-delivered'], $allowed);
    }
}
