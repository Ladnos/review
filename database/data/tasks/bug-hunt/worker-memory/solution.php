<?php

declare(strict_types=1);

final class Permissions
{
    /** @var array<int, list<string>> */
    private array $loaded = [];

    /** @param Closure(int): list<string> $load запрос к базе */
    public function __construct(private readonly Closure $load) {}

    public function can(int $userId, string $permission): bool
    {
        $this->loaded[$userId] ??= ($this->load)($userId);

        return in_array($permission, $this->loaded[$userId], true);
    }
}
