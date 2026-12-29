<?php

return [
    'title' => 'Пользователи без заказов',
    'level' => 'junior',
    'minutes' => 10,
    'source' => 'https://www.postgresql.org/docs/current/functions-subquery.html',
    'lesson' => 'db/01-select#JOIN',
    'q' => <<<'MD'
Выведите `id` и `name` пользователей, у которых нет ни одного заказа. Сортировка по `id`.

Потом объясните, почему запрос с `NOT IN` здесь вернёт **пустой результат**:

```sql
SELECT id, name FROM users WHERE id NOT IN (SELECT user_id FROM orders);
```
MD,
    'hints' => ['`NOT EXISTS` или `LEFT JOIN ... IS NULL`.', 'Есть ли в `orders.user_id` значения `NULL`?'],
    'rubric' => [
        ['critical', 'Запрос верный'],
        ['critical', 'Объясняет ловушку `NOT IN` с `NULL`: сравнение даёт `NULL`, а не `TRUE`'],
        ['middle', 'Знает, какой индекс поможет: `orders(user_id)`'],
    ],
    'a' => '`id NOT IN (1, 2, NULL)` раскрывается в `id <> 1 AND id <> 2 AND id <> NULL`. Последнее условие всегда `NULL`, поэтому строка никогда не проходит. `NOT EXISTS` этой проблемы не имеет.',
];
