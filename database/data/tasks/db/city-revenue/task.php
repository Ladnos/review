<?php

return [
    'title' => 'Выручка по городам',
    'level' => 'junior',
    'minutes' => 15,
    'source' => 'https://www.postgresql.org/docs/current/queries-table-expressions.html',
    'lesson' => 'db/01-select#GROUP BY и HAVING',
    'origin' => ['thecode.media: задачи по SQL для собеседования', 'https://thecode.media/zadachi-po-sql-dlya-sobesedovaniya/'],
    'q' => <<<'MD'
Для каждого города выведите `city`, `users` (сколько пользователей зарегистрировано) и `revenue` (сумма **оплаченных** заказов).

- Пользователи без заказов тоже считаются, выручка тогда `0`.
- Пустой город — `Не указан`.
- Сортировка по выручке по убыванию.
MD,
    'hints' => ['Условие `status = \'paid\'` в `WHERE` превратит `LEFT JOIN` в `INNER JOIN`.', 'После соединения пользователь повторяется столько раз, сколько у него заказов.'],
    'rubric' => [
        ['critical', 'Фильтр по статусу стоит в `ON`, а не в `WHERE`'],
        ['critical', '`COUNT(DISTINCT u.id)`: соединение размножает строки'],
        ['middle', '`COALESCE` для города и суммы'],
        ['plus', 'Объясняет разницу `WHERE` и `HAVING`'],
    ],
    'a' => 'Условие на правую таблицу в `WHERE` отбрасывает строки с `NULL`, то есть пользователей без оплаченных заказов. В `ON` оно влияет только на то, какие заказы присоединятся.',
];
