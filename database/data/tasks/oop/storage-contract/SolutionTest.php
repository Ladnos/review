<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_backup_copies_everything(): void
    {
        $target = new MemoryStorage;

        $this->assertSame(2, backup(new ArchiveStorage(['a.txt' => 'А', 'b.txt' => 'Б']), $target));
        $this->assertSame(['a.txt' => 'А', 'b.txt' => 'Б'], $target->all());
    }

    public function test_archive_does_not_pretend_to_be_writable(): void
    {
        $this->assertFalse(method_exists(ArchiveStorage::class, 'save'));

        $this->expectException(TypeError::class);
        backup(new MemoryStorage(['a.txt' => 'А']), new ArchiveStorage([]));
    }

    public function test_memory_storage_reads_and_writes(): void
    {
        $this->assertInstanceOf(Reader::class, new MemoryStorage);
        $this->assertInstanceOf(Writer::class, new MemoryStorage);
    }
}
