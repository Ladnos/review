<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_total_and_repeated_add(): void
    {
        $cart = new Cart;
        $cart->add('tea', 10000, 2);
        $cart->add('tea', 10000);
        $cart->add('honey', 50050);

        $this->assertSame(3, $cart->quantityOf('tea'));
        $this->assertSame(80050, $cart->total());
    }

    public function test_remove(): void
    {
        $cart = new Cart;
        $cart->add('tea', 100);
        $cart->remove('tea');
        $cart->remove('unknown');

        $this->assertSame(0, $cart->total());
        $this->assertSame(0, $cart->quantityOf('tea'));
    }

    public function test_broken_rule_leaves_the_cart_unchanged(): void
    {
        $cart = new Cart;
        $cart->add('tea', 100, 9);

        foreach ([['tea', 100, 2], ['tea', 200, 1], ['tea', 100, -3], ['honey', 100, 0], ['honey', -1, 1], ['honey', 100, 11]] as $arguments) {
            try {
                $cart->add(...$arguments);
                $this->fail('Ожидалось исключение: '.json_encode($arguments));
            } catch (DomainException) {
                $this->assertSame(900, $cart->total());
                $this->assertSame(0, $cart->quantityOf('honey'));
            }
        }
    }

    public function test_limit_of_different_products(): void
    {
        $cart = new Cart;
        for ($i = 1; $i <= 50; $i++) {
            $cart->add("sku-{$i}", 1);
        }
        $cart->add('sku-1', 1);

        $this->expectException(DomainException::class);
        $cart->add('sku-51', 1);
    }
}
