<?php

declare(strict_types=1);

interface Reader
{
    /** @return array<string, string> имя => содержимое */
    public function all(): array;
}

interface Writer
{
    public function save(string $name, string $content): void;
}

final class MemoryStorage implements Reader, Writer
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

final readonly class ArchiveStorage implements Reader
{
    /** @param array<string, string> $files */
    public function __construct(private array $files) {}

    public function all(): array
    {
        return $this->files;
    }
}

function backup(Reader $from, Writer $to): int
{
    $files = $from->all();
    foreach ($files as $name => $content) {
        $to->save($name, $content);
    }

    return count($files);
}
