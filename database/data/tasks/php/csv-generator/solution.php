<?php

declare(strict_types=1);

/** @return Generator<int, array<string, string>> */
function readCsv(string $path): Generator
{
    $file = fopen($path, 'rb');
    if ($file === false) {
        throw new RuntimeException("Не удалось открыть {$path}");
    }

    try {
        $header = fgetcsv($file, escape: '');
        if ($header === false) {
            return;
        }

        for ($number = 2; ($row = fgetcsv($file, escape: '')) !== false; $number++) {
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count($header)) {
                throw new UnexpectedValueException("Запись {$number}: неверное число полей");
            }

            yield array_combine($header, $row);
        }
    } finally {
        fclose($file);
    }
}

/** @return Generator<int, list<mixed>> */
function chunk(iterable $items, int $size): Generator
{
    $chunk = [];
    foreach ($items as $item) {
        $chunk[] = $item;
        if (count($chunk) === $size) {
            yield $chunk;
            $chunk = [];
        }
    }
    if ($chunk !== []) {
        yield $chunk;
    }
}
