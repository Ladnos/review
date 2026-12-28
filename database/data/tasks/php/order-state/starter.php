<?php

declare(strict_types=1);

enum OrderStatus: string
{
    case New = 'new';

    public function canMoveTo(self $next): bool
    {
        throw new LogicException('todo');
    }

    public function isFinal(): bool
    {
        throw new LogicException('todo');
    }
}

final class Order
{
    public function status(): OrderStatus
    {
        throw new LogicException('todo');
    }

    public function moveTo(OrderStatus $next): void
    {
        throw new LogicException('todo');
    }

    /** @return list<OrderStatus> */
    public function history(): array
    {
        throw new LogicException('todo');
    }
}
