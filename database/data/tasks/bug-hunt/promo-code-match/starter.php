<?php

declare(strict_types=1);

/** @param array<string, int> $discounts скидки в процентах: ['0E12' => 50] */
function discountFor(string $code, array $discounts): int
{
    foreach ($discounts as $known => $percent) {
        if ($known == $code) {
            return $percent;
        }
    }

    return 0;
}
