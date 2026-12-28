<?php

declare(strict_types=1);

interface Storage
{
    /** @return array<string, string> имя => содержимое */
    public function all(): array;

    public function save(string $name, string $content): void;
}

final class MemoryStorage implements Storage
{
    /** @param array<string, string> $files */
    public function __construct(private array $files = []) {}

    public function all(): array
    {
        return $this->files;
    }

    public function save(string $name, string $content): void
    {
        $this->files[$name] = $content;
    }
}

final readonly class ArchiveStorage implements Storage
{
    /** @param array<string, string> $files */
    public function __construct(private array $files) {}

    public function all(): array
    {
        return $this->files;
    }

    public function save(string $name, string $content): void
    {
        throw new LogicException('Архив доступен только для чтения');
    }
}

function backup(Storage $from, Storage $to): int
{
    foreach ($from->all() as $name => $content) {
        $to->save($name, $content);
    }

    return count($from->all());
}
