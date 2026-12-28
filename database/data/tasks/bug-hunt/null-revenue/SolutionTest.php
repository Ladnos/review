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
        $this->db->statement('CREATE TABLE ext_sales (id INTEGER PRIMARY KEY, shop_id INTEGER, amount INTEGER, fee INTEGER NULL)');
    }

    public function test_sale_without_fee_is_counted(): void
    {
        $this->db->table('ext_sales')->insert([
            ['shop_id' => 1, 'amount' => 1000, 'fee' => 100],
            ['shop_id' => 1, 'amount' => 500, 'fee' => null],
        ]);

        $this->assertSame(1400, profit($this->db, 1));
    }

    public function test_new_shop_has_zero(): void
    {
        $this->assertSame(0, profit($this->db, 99));
    }
}
