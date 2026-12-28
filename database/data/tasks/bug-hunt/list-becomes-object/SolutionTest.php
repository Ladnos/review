<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_result_is_a_list_when_the_first_method_is_disabled(): void
    {
        $json = deliveryMethodsJson([['name' => 'Почта', 'active' => false], ['name' => 'Курьер', 'active' => true]]);

        $this->assertSame('[{"name":"Курьер","active":true}]', $json);
    }

    public function test_result_is_an_empty_list_when_everything_is_disabled(): void
    {
        $this->assertSame('[]', deliveryMethodsJson([['name' => 'Почта', 'active' => false]]));
    }
}
