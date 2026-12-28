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
        $this->db->statement('CREATE TABLE invoices (id INTEGER PRIMARY KEY, user_id INTEGER, number TEXT, company TEXT)');
        $this->db->table('invoices')->insert([
            ['user_id' => 1, 'number' => 'A-1', 'company' => 'Ромашка'],
            ['user_id' => 1, 'number' => 'A-2', 'company' => 'Василёк'],
            ['user_id' => 2, 'number' => 'B-1', 'company' => 'Ромашка'],
        ]);
    }

    public function test_only_own_invoices_are_found(): void
    {
        $this->assertSame(['A-1'], searchInvoices($this->db, 1, 'Ромашка'));
        $this->assertSame([], searchInvoices($this->db, 2, 'A-'));
    }

    public function test_search_by_number_or_company(): void
    {
        $this->assertSame(['A-1', 'A-2'], searchInvoices($this->db, 1, 'A-'));
        $this->assertSame(['A-2'], searchInvoices($this->db, 1, 'Василёк'));
    }
}
