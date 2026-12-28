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
        $this->db->statement('CREATE TABLE subscribers (id INTEGER PRIMARY KEY, email TEXT, notified BOOLEAN)');
    }

    public function test_everyone_gets_exactly_one_letter(): void
    {
        $emails = array_map(fn (int $i): string => "user{$i}@example.com", range(1, 7));
        foreach ($emails as $email) {
            $this->db->table('subscribers')->insert(['email' => $email, 'notified' => false]);
        }

        $sent = [];
        sendPending($this->db, function (string $email) use (&$sent): void {
            $sent[] = $email;
        });

        $this->assertSame($emails, $sent);
    }
}
