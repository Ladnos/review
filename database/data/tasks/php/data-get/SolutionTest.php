<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    private const DATA = ['user' => ['name' => 'Аня', 'email' => null, 'phones' => [['number' => 1], ['number' => 2], []]]];

    public function test_nested_value_and_default(): void
    {
        $this->assertSame('Аня', get(self::DATA, 'user.name'));
        $this->assertSame('нет', get(self::DATA, 'user.city', 'нет'));
        $this->assertSame('нет', get(self::DATA, 'user.name.first', 'нет'));
        $this->assertSame('нет', get(self::DATA, 'user.name.0', 'нет'));
    }

    public function test_null_is_a_real_value(): void
    {
        $this->assertNull(get(self::DATA, 'user.email', 'нет'));
    }

    public function test_wildcard(): void
    {
        $this->assertSame([1, 2, 0], get(self::DATA, 'user.phones.*.number', 0));
        $this->assertSame([['number' => 1], ['number' => 2], []], get(self::DATA, 'user.phones.*'));
        $this->assertSame('нет', get(self::DATA, 'user.name.*', 'нет'));
    }
}
