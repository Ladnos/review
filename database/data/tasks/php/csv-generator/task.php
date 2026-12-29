<?php

return [
    'title' => 'Прочитать огромный CSV и собрать отчёт',
    'level' => 'middle',
    'minutes' => 30,
    'source' => 'https://www.php.net/manual/en/language.generators.overview.php',
    'lesson' => 'php/04-functions-memory#Генераторы',
    'q' => <<<'MD'
Файл на 5 ГБ не помещается в память. Напишите:

```php
/** @return Generator<int, array<string, string>> строки как ассоциативные массивы */
function readCsv(string $path): Generator;

/** @return Generator<int, list<mixed>> пачки по $size элементов */
function chunk(iterable $items, int $size): Generator;
```

- Первая строка — заголовки. Пустые строки пропускаются.
- Если число полей не совпало с заголовком — `UnexpectedValueException` с номером записи: заголовок — запись 1, пустые строки тоже считаются.
- Файл закрывается, даже если чтение прервали.
- Последняя неполная пачка не теряется.
MD,
    'hints' => ['`fgetcsv` сам разбирает кавычки, `explode(\',\')` — нет.', '`try { ... } finally { fclose(...) }` работает и в генераторе.', 'Пустую строку `fgetcsv` возвращает как `[null]`.'],
    'rubric' => [
        ['critical', 'Читает построчно и отдаёт через `yield`'],
        ['critical', 'Корректно разбирает кавычки и запятые внутри поля'],
        ['critical', 'Последняя пачка не теряется'],
        ['middle', 'Закрывает файл в `finally`'],
        ['plus', 'Предлагает вставлять пачками в БД и знает `LazyCollection`'],
    ],
    'a' => 'Генератор держит в памяти одну строку. `finally` выполнится и когда из `foreach` вышли через `break`: при уничтожении генератора. Но если написать `iterator_to_array()`, вся экономия пропадёт.',
];
