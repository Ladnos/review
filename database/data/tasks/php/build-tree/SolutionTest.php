<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_builds_nested_tree_in_input_order(): void
    {
        $tree = buildTree([
            ['id' => 3, 'parent_id' => 1, 'name' => 'Чай'],
            ['id' => 1, 'parent_id' => null, 'name' => 'Напитки'],
            ['id' => 2, 'parent_id' => 1, 'name' => 'Кофе'],
            ['id' => 4, 'parent_id' => 2, 'name' => 'Зёрна'],
            ['id' => 5, 'parent_id' => null, 'name' => 'Посуда'],
        ]);

        $this->assertSame([
            ['id' => 1, 'name' => 'Напитки', 'children' => [
                ['id' => 3, 'name' => 'Чай', 'children' => []],
                ['id' => 2, 'name' => 'Кофе', 'children' => [['id' => 4, 'name' => 'Зёрна', 'children' => []]]],
            ]],
            ['id' => 5, 'name' => 'Посуда', 'children' => []],
        ], $tree);
    }

    public function test_orphans_and_empty_list(): void
    {
        $this->assertSame([], buildTree([['id' => 2, 'parent_id' => 99, 'name' => 'Потерянная']]));
        $this->assertSame([], buildTree([]));
    }

    public function test_is_fast_on_many_rows(): void
    {
        $rows = [['id' => 1, 'parent_id' => null, 'name' => 'root']];
        for ($id = 2; $id <= 20000; $id++) {
            $rows[] = ['id' => $id, 'parent_id' => intdiv($id, 2), 'name' => "n$id"];
        }

        $started = hrtime(true);
        $tree = buildTree($rows);

        $this->assertCount(2, $tree[0]['children']);
        $this->assertLessThan(2.0, (hrtime(true) - $started) / 1e9, 'Похоже на O(n²)');
    }
}
