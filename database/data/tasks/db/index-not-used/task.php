<?php

return [
    'title' => 'Почему индекс не используется',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 25,
    'source' => 'https://www.postgresql.org/docs/current/indexes.html',
    'lesson' => 'db/03-indexes#Составной индекс',
    'origin' => ['thecode.media: задачи на оконные функции', 'https://thecode.media/zadachi-sql-okonnye-funkcii/'],
    'q' => <<<'MD'
В `orders` 20 млн строк. Есть индексы `(created_at)`, `(user_id, status)` и `users(email)`. Для каждого запроса скажите, почему индекс не поможет или поможет плохо, и как это исправить.

```sql
-- 1
SELECT * FROM orders WHERE date(created_at) = '2026-04-15';
-- 2
SELECT * FROM users WHERE lower(email) = 'alina@example.com';
-- 3
SELECT * FROM users WHERE email LIKE '%@example.com';
-- 4
SELECT * FROM orders WHERE status = 'paid';
-- 5
SELECT * FROM orders WHERE user_id = 1 OR created_at > now() - interval '1 hour';
```

Затем: что вы посмотрите в выводе `EXPLAIN (ANALYZE, BUFFERS)`?
MD,
    'hints' => ['Индекс хранит значения столбца, а не результат функции от него.', 'Составной индекс работает слева направо.', 'Если подходит половина таблицы, что дешевле: прыгать по индексу или прочитать всё подряд?'],
    'rubric' => [
        ['critical', '1: функция от столбца; нужен диапазон `>= день AND < следующий день`'],
        ['critical', '2: нужен индекс по выражению `lower(email)`'],
        ['critical', '4: `status` не первый в индексе и плохо отсеивает строки'],
        ['middle', '3: B-tree не ищет по окончанию строки; помогают `pg_trgm` + GIN или хранение домена отдельно'],
        ['middle', '5: `OR` по разным индексам может решить Bitmap Or; иначе `UNION`'],
        ['middle', 'В `EXPLAIN` сравнивает оценку строк с реальностью и ищет Seq Scan с большим числом отброшенных строк'],
        ['plus', 'Упоминает частичный индекс и skip scan в PostgreSQL 18'],
    ],
    'a' => <<<'MD'
1. `WHERE created_at >= '2026-04-15' AND created_at < '2026-04-16'`.
2. `CREATE INDEX ON users (lower(email))`.
3. Обычный индекс хорош только для начала строки. Для поиска по любой части — расширение `pg_trgm` и GIN-индекс.
4. Если оплачена большая часть заказов, последовательное чтение дешевле, и планировщик прав. Для **редкого** статуса поможет частичный индекс: `CREATE INDEX ON orders (created_at) WHERE status = 'new'`.
5. PostgreSQL часто сам объединит два индекса (`BitmapOr`), поэтому сначала смотрят план.

PostgreSQL 18 умеет skip scan: иногда использует `(user_id, status)` и без условия на `user_id`, но это выгодно, только когда различных `user_id` мало.
MD,
];
