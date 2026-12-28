<?php

declare(strict_types=1);

require_once __DIR__.'/solution.php';

final class SolutionTest extends PHPUnit\Framework\TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = tempnam(sys_get_temp_dir(), 'csv');
    }

    protected function tearDown(): void
    {
        unlink($this->path);
    }

    public function test_reads_quoted_fields_and_skips_empty_lines(): void
    {
        file_put_contents($this->path, "id,name\n1,\"Иванов, Пётр\"\n\n2,Анна\n");

        $this->assertSame([
            ['id' => '1', 'name' => 'Иванов, Пётр'],
            ['id' => '2', 'name' => 'Анна'],
        ], iterator_to_array(readCsv($this->path), false));
    }

    public function test_reports_broken_record(): void
    {
        file_put_contents($this->path, "id,name\n1,Анна\n\n2\n");
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('4');
        iterator_to_array(readCsv($this->path), false);
    }

    public function test_memory_stays_flat(): void
    {
        $file = fopen($this->path, 'wb');
        fwrite($file, "id,name\n");
        for ($i = 0; $i < 100_000; $i++) {
            fwrite($file, "{$i},".str_repeat('x', 50)."\n");
        }
        fclose($file);

        $before = memory_get_usage();
        $rows = 0;
        foreach (chunk(readCsv($this->path), 1000) as $part) {
            $rows += count($part);
            $this->assertLessThan(5_000_000, memory_get_usage() - $before);
        }
        $this->assertSame(100_000, $rows);
    }

    public function test_chunk_keeps_the_tail(): void
    {
        $this->assertSame([[1, 2], [3]], iterator_to_array(chunk([1, 2, 3], 2), false));
        $this->assertSame([], iterator_to_array(chunk([], 2), false));
    }
}
