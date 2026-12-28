<?php

declare(strict_types=1);

/** Переводит цену из прайса ('19.99', '20', '0.5') в копейки. */
function toKopecks(string $price): int
{
    return (int) ((float) $price * 100);
}
