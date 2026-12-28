<?php

declare(strict_types=1);

require_once __DIR__.'/solution.php';

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SolutionTest extends TestCase
{
    public function test_full_query(): void
    {
        $query = Query::table('orders')->where('status', '=', 'paid')->whereIn('user_id', [1, 2])->orderBy('id', 'desc')->limit(10);

        $this->assertSame('SELECT * FROM "orders" WHERE "status" = ? AND "user_id" IN (?, ?) ORDER BY "id" DESC LIMIT 10', $query->sql());
        $this->assertSame(['paid', 1, 2], $query->bindings());
    }

    public function test_is_immutable(): void
    {
        $base = Query::table('orders')->where('status', '=', 'paid');
        $base->where('id', '>', 5)->limit(1);

        $this->assertSame('SELECT * FROM "orders" WHERE "status" = ?', $base->sql());
        $this->assertSame(['paid'], $base->bindings());
    }

    public function test_works_on_a_real_database(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec("INSERT INTO users (name) VALUES ('Аня'), ('Олег')");
        $names = function (Query $query) use ($pdo): array {
            $statement = $pdo->prepare($query->sql());
            $statement->execute($query->bindings());

            return array_column($statement->fetchAll(PDO::FETCH_ASSOC), 'name');
        };

        $this->assertSame(['Олег', 'Аня'], $names(Query::table('users')->orderBy('id', 'desc')));
        $this->assertSame([], $names(Query::table('users')->where('name', '=', "' OR 1=1 --")));
        $this->assertSame([], $names(Query::table('users')->whereIn('id', [])));
    }

    #[TestWith(['id; DROP TABLE users', '=', 'asc'])]
    #[TestWith(['id', '= 1 OR 1 =', 'asc'])]
    #[TestWith(['id', '=', 'desc; DROP TABLE users'])]
    public function test_rejects_injection(string $column, string $operator, string $direction): void
    {
        $this->expectException(InvalidArgumentException::class);
        Query::table('users')->where($column, $operator, 1)->orderBy('id', $direction);
    }
}
