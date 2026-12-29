<?php

return [
    'title' => 'Доля отменённых заказов по месяцам',
    'level' => 'junior',
    'minutes' => 15,
    'source' => 'https://www.postgresql.org/docs/current/sql-expressions.html#SYNTAX-AGGREGATES',
    'lesson' => 'db/01-select#GROUP BY и HAVING',
    'origin' => ['thecode.media: задачи по SQL для собеседования', 'https://thecode.media/zadachi-po-sql-dlya-sobesedovaniya/'],
    'q' => <<<'MD'
Для каждого месяца, в котором были заказы, выведите:

- `month` в формате `2026-01`;
- `total` — всего заказов;
- `cancelled_percent` — процент отменённых с одним знаком после запятой.

Сортировка по месяцу.
MD,
    'hints' => ['`COUNT(*) FILTER (WHERE ...)` считает только подходящие строки.', 'Что даст `1 / 4` в PostgreSQL?'],
    'rubric' => [
        ['critical', 'Не делит целое на целое: `1 / 4 = 0`'],
        ['critical', 'Считает всё за один проход по таблице'],
        ['middle', 'Использует `FILTER` или `CASE` внутри агрегата'],
        ['plus', 'Упоминает часовой пояс при группировке по месяцам'],
    ],
    'a' => 'В PostgreSQL и SQL Server деление целых отбрасывает дробную часть; в MySQL `/` вернёт дробь. Умножение на `100.0` переводит вычисление в `numeric`. В MySQL нет `FILTER`, там пишут `SUM(CASE WHEN ... THEN 1 ELSE 0 END)`.',
];
