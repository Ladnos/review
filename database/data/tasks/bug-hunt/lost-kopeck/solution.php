<?php

declare(strict_types=1);

/** Переводит цену из прайса ('19.99', '20', '0.5') в копейки. */
function toKopecks(string $price): int
{
    if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/D', $price, $parts)) {
        throw new InvalidArgumentException("Неверная цена: {$price}");
    }

    return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
}
