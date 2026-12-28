<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    private const array PRODUCT = ['stock' => 5, 'gift' => true, 'description' => 'Чай'];

    public function test_falsy_values_are_saved(): void
    {
        $this->assertSame(
            ['stock' => 0, 'gift' => false, 'description' => null],
            applyChanges(self::PRODUCT, ['stock' => 0, 'gift' => false, 'description' => null]),
        );
    }

    public function test_missing_fields_stay_the_same(): void
    {
        $this->assertSame(self::PRODUCT, applyChanges(self::PRODUCT, []));
        $this->assertSame(7, applyChanges(self::PRODUCT, ['stock' => 7])['stock']);
    }
}
