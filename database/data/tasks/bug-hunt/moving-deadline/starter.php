<?php

declare(strict_types=1);

final class Order
{
    public function __construct(public readonly DateTime $createdAt) {}

    public function deliveryDate(): DateTime
    {
        return $this->createdAt->modify('+3 days');
    }
}
