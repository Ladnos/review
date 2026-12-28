<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_every_item_is_printed_once(): void
    {
        $items = [['name' => 'Чай', 'price' => 100], ['name' => 'Мёд', 'price' => 500], ['name' => 'Сыр', 'price' => 900]];

        $this->assertSame(['Чай: 90', 'Мёд: 450', 'Сыр: 810'], receipt($items, 10));
    }

    public function test_empty_cart(): void
    {
        $this->assertSame([], receipt([], 10));
    }
}
