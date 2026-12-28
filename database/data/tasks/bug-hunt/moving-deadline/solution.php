<?php

declare(strict_types=1);

final class Order
{
    public function __construct(public readonly DateTimeImmutable $createdAt) {}

    public function deliveryDate(): DateTimeImmutable
    {
        return $this->createdAt->modify('+3 days');
    }
}
