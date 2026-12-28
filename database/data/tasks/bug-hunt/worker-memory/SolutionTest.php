<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_permissions_do_not_leak_to_the_next_user(): void
    {
        $permissions = new Permissions(fn (int $id): array => $id === 1 ? ['admin'] : []);

        $this->assertTrue($permissions->can(1, 'admin'));
        $this->assertFalse($permissions->can(2, 'admin'));
    }

    public function test_permissions_are_loaded_once_per_user(): void
    {
        $calls = 0;
        $permissions = new Permissions(function () use (&$calls): array {
            $calls++;

            return [];
        });
        $permissions->can(1, 'a');
        $permissions->can(1, 'b');

        $this->assertSame(1, $calls);
    }
}
