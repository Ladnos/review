<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Connection;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $capsule = new Manager;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->db = $capsule->getConnection();
        $this->db->statement('CREATE TABLE orders (id INTEGER PRIMARY KEY, product_id INTEGER, qty INTEGER)');
        $this->db->statement('CREATE TABLE stock (product_id INTEGER PRIMARY KEY, qty INTEGER CHECK (qty >= 0))');
        $this->db->table('stock')->insert(['product_id' => 1, 'qty' => 5]);
    }

    public function test_failed_order_leaves_nothing_behind(): void
    {
        $this->assertFalse(placeOrder($this->db, 1, 6));
        $this->assertSame(0, $this->db->table('orders')->count());
        $this->assertSame(5, $this->db->table('stock')->value('qty'));
    }

    public function test_successful_order(): void
    {
        $this->assertTrue(placeOrder($this->db, 1, 5));
        $this->assertSame(1, $this->db->table('orders')->count());
        $this->assertSame(0, $this->db->table('stock')->value('qty'));
    }
}
