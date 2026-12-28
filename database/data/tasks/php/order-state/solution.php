<?php

declare(strict_types=1);

enum OrderStatus: string
{
    case New = 'new';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function canMoveTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedNext() === [];
    }

    /** @return list<self> */
    private function allowedNext(): array
    {
        return match ($this) {
            self::New => [self::Paid, self::Cancelled],
            self::Paid => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }
}

final class Order
{
    /** @var non-empty-list<OrderStatus> */
    private array $history = [OrderStatus::New];

    public function status(): OrderStatus
    {
        return $this->history[array_key_last($this->history)];
    }

    public function moveTo(OrderStatus $next): void
    {
        if (! $this->status()->canMoveTo($next)) {
            throw new DomainException("Нельзя перейти из {$this->status()->value} в {$next->value}");
        }

        $this->history[] = $next;
    }

    /** @return list<OrderStatus> */
    public function history(): array
    {
        return $this->history;
    }
}
