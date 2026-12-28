<?php

declare(strict_types=1);

final class Permissions
{
    /** @var list<string>|null */
    private ?array $loaded = null;

    /** @param Closure(int): list<string> $load запрос к базе */
    public function __construct(private readonly Closure $load) {}

    public function can(int $userId, string $permission): bool
    {
        $this->loaded ??= ($this->load)($userId);

        return in_array($permission, $this->loaded, true);
    }
}
