<?php

declare(strict_types=1);

/**
 * @param  list<array{id: int, parent_id: ?int, name: string}>  $rows
 * @return list<array{id: int, name: string, children: list<array>}>
 */
function buildTree(array $rows): array
{
    $byParent = [];
    foreach ($rows as $row) {
        $byParent[$row['parent_id'] ?? 0][] = $row;
    }

    $children = function (int $parentId) use (&$children, $byParent): array {
        return array_map(
            fn (array $row): array => ['id' => $row['id'], 'name' => $row['name'], 'children' => $children($row['id'])],
            $byParent[$parentId] ?? [],
        );
    };

    return $children(0);
}
