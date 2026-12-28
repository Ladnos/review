<?php

declare(strict_types=1);

/** @param array<string, int> $discounts скидки в процентах: ['0E12' => 50] */
function discountFor(string $code, array $discounts): int
{
    foreach ($discounts as $known => $percent) {
        // Код из одних цифр PHP превращает в целый ключ массива, поэтому возвращаем ему строку.
        if ((string) $known === $code) {
            return $percent;
        }
    }

    return 0;
}
