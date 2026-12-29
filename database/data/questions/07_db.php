<?php

return [
    'slug' => 'db',
    'name' => 'Базы данных и SQL',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Какие виды JOIN бывают?',
            'source' => 'https://www.postgresql.org/docs/current/queries-table-expressions.html',
            'lesson' => 'db/01-select#JOIN',
            'a' => <<<'MD'
- `INNER JOIN` — только строки, у которых есть совпадение в обеих таблицах.
- `LEFT JOIN` — все строки левой таблицы + совпадения справа (иначе `NULL`).
- `RIGHT JOIN` — наоборот.
- `FULL OUTER JOIN` — все строки обеих таблиц (в MySQL нет, эмулируется `UNION` двух `LEFT JOIN`).
- `CROSS JOIN` — декартово произведение.
- `SELF JOIN` — таблица соединяется сама с собой (сотрудник → руководитель).

Найти пользователей без заказов:

```sql
SELECT u.* FROM users u
LEFT JOIN orders o ON o.user_id = u.id
WHERE o.id IS NULL;
```
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Чем WHERE отличается от HAVING?',
            'source' => 'https://www.postgresql.org/docs/current/queries-table-expressions.html',
            'lesson' => 'db/01-select#GROUP BY и HAVING',
            'a' => <<<'MD'
- `WHERE` фильтрует **строки до группировки**, нельзя использовать агрегатные функции.
- `HAVING` фильтрует **группы после** `GROUP BY`, можно использовать агрегаты.

```sql
SELECT user_id, COUNT(*) AS cnt
FROM orders
WHERE status = 'paid'        -- сначала отбор строк
GROUP BY user_id
HAVING COUNT(*) > 5;         -- потом отбор групп
```

Логический порядок выполнения: `FROM/JOIN → WHERE → GROUP BY → HAVING → SELECT → DISTINCT → ORDER BY → LIMIT`. Поэтому алиас из `SELECT` нельзя использовать в `WHERE` (в MySQL можно в `HAVING` и `ORDER BY`).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают индексы? Что такое B-Tree индекс?',
            'source' => 'https://use-the-index-luke.com/sql/anatomy',
            'lesson' => 'db/03-indexes#Что такое B-tree',
            'a' => <<<'MD'
Индекс — отдельная структура данных, которая позволяет найти строки без полного сканирования таблицы. Цена: место на диске и замедление `INSERT/UPDATE/DELETE`.

**B-Tree** (по умолчанию в MySQL InnoDB и PostgreSQL) — сбалансированное дерево, ключи отсортированы. Поддерживает `=`, `<`, `>`, `BETWEEN`, `IN`, `LIKE 'abc%'`, `ORDER BY` по индексу. Поиск за O(log n).

Другие типы: **Hash** (только `=`), **GIN** (массивы, JSONB, полнотекст в PostgreSQL), **GiST** (геоданные), **BRIN** (огромные упорядоченные таблицы), **FULLTEXT** (MySQL).

В InnoDB первичный ключ — **кластерный индекс**: данные хранятся в листьях дерева PK. Вторичные индексы хранят значение PK, поэтому поиск по ним = поиск по вторичному + поиск по PK (если индекс не покрывающий).

Индекс **не используется**, если к колонке применена функция (`WHERE YEAR(created_at) = 2024`), `LIKE '%abc'`, несовпадение типов, низкая селективность.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое составной индекс и правило самого левого префикса?',
            'source' => 'https://www.postgresql.org/docs/current/indexes-multicolumn.html',
            'lesson' => 'db/03-indexes#Составной индекс',
            'a' => <<<'MD'
Составной индекс строится по нескольким колонкам: `INDEX (a, b, c)`. Данные сортируются сначала по `a`, внутри — по `b`, затем по `c`.

**Leftmost prefix:** индекс используется для условий по `a`, `a,b`, `a,b,c`, но **не** для `b` или `b,c` без `a`.

```sql
-- INDEX(status, created_at)
WHERE status = 'paid' AND created_at > '2024-01-01'  -- ✓
WHERE status = 'paid' ORDER BY created_at             -- ✓ без filesort
WHERE created_at > '2024-01-01'                       -- ✗
```

Порядок колонок: сначала поля с условием **равенства**, затем с **диапазоном**/сортировкой; после диапазонного условия следующие колонки индекса для поиска уже не используются.

**Нюанс для сильного ответа:** современные СУБД умеют *skip scan* (MySQL 8.0.13+, PostgreSQL 18+): если у первой колонки мало разных значений, индекс может помочь и без условия по ней. Рассчитывать на это при проектировании не стоит, правило префикса остаётся главным.

**Покрывающий индекс** — содержит все колонки, нужные запросу; данные читаются только из индекса (`Using index` в EXPLAIN).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как анализировать медленный запрос? Что показывает EXPLAIN?',
            'source' => 'https://www.postgresql.org/docs/current/using-explain.html',
            'lesson' => 'db/03-indexes#EXPLAIN',
            'a' => <<<'MD'
1. Найти медленные запросы: slow query log в MySQL, `pg_stat_statements` в PostgreSQL, Telescope/Debugbar/APM.
2. Выполнить `EXPLAIN` (или `EXPLAIN ANALYZE` — с реальным выполнением).

Ключевое в MySQL `EXPLAIN`:
- `type`: `ALL` (полное сканирование — плохо) → `index` → `range` → `ref` → `eq_ref` → `const` (лучше);
- `key` — какой индекс выбран, `possible_keys`;
- `rows` — оценка просматриваемых строк;
- `Extra`: `Using filesort`, `Using temporary` (плохо), `Using index` (покрывающий — хорошо).

В PostgreSQL: `Seq Scan`, `Index Scan`, `Index Only Scan`, `Bitmap Heap Scan`, сравнение `cost`/`rows` с `actual`.

Типовые решения: добавить подходящий индекс, переписать запрос (убрать функции над колонками, `OR` → `UNION`), не выбирать `SELECT *`, keyset-пагинация вместо большого `OFFSET`, денормализация или кеш.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое ACID?',
            'source' => 'https://www.postgresql.org/docs/current/tutorial-transactions.html',
            'lesson' => 'db/04-transactions#ACID',
            'a' => <<<'MD'
Свойства транзакций:

- **Atomicity (атомарность)** — транзакция выполняется целиком или не выполняется вовсе.
- **Consistency (согласованность)** — после транзакции данные удовлетворяют всем ограничениям (FK, UNIQUE, CHECK).
- **Isolation (изолированность)** — параллельные транзакции не мешают друг другу (степень зависит от уровня изоляции).
- **Durability (долговечность)** — после коммита данные сохранятся даже при сбое (WAL / redo log).

Пример: перевод денег — списание и зачисление должны пройти вместе.
MD,
        ],
        [
            'level' => 'senior',
            'q' => 'Какие уровни изоляции транзакций существуют и какие аномалии они предотвращают?',
            'source' => 'https://www.postgresql.org/docs/current/transaction-iso.html',
            'lesson' => 'db/04-transactions#Уровни изоляции',
            'a' => <<<'MD'
**Аномалии:**
- **Dirty read** — чтение незакоммиченных данных другой транзакции.
- **Non-repeatable read** — повторное чтение строки даёт другой результат (её изменили и закоммитили).
- **Phantom read** — повторный запрос по условию возвращает новые строки.
- **Lost update** / **write skew** — потеря изменений при параллельной записи.

| Уровень | Dirty | Non-repeatable | Phantom |
|---|---|---|---|
| Read Uncommitted | возможно | возможно | возможно |
| Read Committed | — | возможно | возможно |
| Repeatable Read | — | — | возможно* |
| Serializable | — | — | — |

\* Таблица показывает **минимум по стандарту**, СУБД могут быть строже. По умолчанию: **MySQL InnoDB — Repeatable Read** (фантомы в основном закрыты MVCC и gap-локами), **PostgreSQL — Read Committed**. В PostgreSQL Read Uncommitted ведёт себя как Read Committed (грязного чтения нет), а в Repeatable Read нет и фантомов.

Реализация через **MVCC**: читатели не блокируют писателей. Снимок данных берётся на каждый **запрос** в Read Committed и на всю **транзакцию** в Repeatable Read. От lost update защищает атомарный `UPDATE ... SET x = x - 1`, `SELECT ... FOR UPDATE` или оптимистичная блокировка (колонка `version`). В PostgreSQL на уровне Repeatable Read конфликтующее обновление упадёт с ошибкой `could not serialize access`, и транзакцию нужно повторить целиком.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое нормализация? Назовите нормальные формы.',
            'source' => 'https://en.wikipedia.org/wiki/Database_normalization',
            'lesson' => 'db/05-design-scale#Нормализация',
            'a' => <<<'MD'
Нормализация — устранение избыточности и аномалий при вставке/обновлении/удалении.

- **1НФ** — атомарные значения, нет повторяющихся групп (не хранить `"tag1,tag2"` в одной ячейке).
- **2НФ** — 1НФ + каждый неключевой атрибут зависит от **всего** составного ключа, а не его части.
- **3НФ** — 2НФ + нет транзитивных зависимостей (неключевые атрибуты не зависят от других неключевых: `city_name` зависит от `city_id`, а не от `user_id`).
- **НФБК (BCNF)** — каждый детерминант является потенциальным ключом.

**Денормализация** — осознанное дублирование ради скорости чтения: счётчики (`comments_count`), кеш-колонки, материализованные представления. Цена — нужно поддерживать согласованность.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем MySQL отличается от PostgreSQL?',
            'source' => 'https://dev.mysql.com/doc/refman/8.4/en/innodb-introduction.html',
            'lesson' => 'db/05-design-scale#MySQL или PostgreSQL',
            'a' => <<<'MD'
**PostgreSQL:**
- строже к стандарту SQL и типам;
- богатые типы: `JSONB` с GIN-индексами, массивы, `UUID`, диапазоны, `hstore`, геоданные (PostGIS);
- частичные индексы, индексы по выражениям, `INCLUDE`;
- CTE, оконные функции, `RETURNING`, `ON CONFLICT`, `LATERAL`;
- транзакционный DDL (можно откатить миграцию);
- MVCC с `VACUUM`.

**MySQL (InnoDB):**
- проще в эксплуатации и репликации, очень распространён;
- кластерный индекс по PK;
- быстрые простые чтения;
- DDL не транзакционный (при падении миграция может остаться наполовину);
- современные версии (8.x) тоже имеют CTE, оконные функции, JSON.

Для сложной аналитики и разнородных данных часто выбирают PostgreSQL, для типичного веба подходят обе.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое оконные функции? Приведите пример.',
            'source' => 'https://www.postgresql.org/docs/current/tutorial-window.html',
            'lesson' => 'db/02-windows-cte#Окно',
            'a' => <<<'MD'
Оконные функции считают значения по набору строк, **не схлопывая их** в одну (в отличие от `GROUP BY`).

```sql
-- последний заказ каждого пользователя
SELECT * FROM (
  SELECT o.*,
         ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY created_at DESC) AS rn
  FROM orders o
) t WHERE rn = 1;

-- накопительная сумма
SELECT created_at, amount,
       SUM(amount) OVER (ORDER BY created_at, id
                         ROWS UNBOUNDED PRECEDING) AS running_total
FROM payments;
```

**Ловушка:** если написать просто `SUM(amount) OVER (ORDER BY created_at)`, рамка по умолчанию — `RANGE`, и строки с одинаковым `created_at` получат одну и ту же сумму сразу за всю группу. Поэтому указывают `ROWS` и добавляют `id` для однозначного порядка.

Функции: `ROW_NUMBER`, `RANK`, `DENSE_RANK`, `LAG`/`LEAD` (предыдущая/следующая строка), `FIRST_VALUE`, `NTILE`, агрегаты с `OVER`. Типичные задачи на собесе: топ-N в группе, вторая по величине зарплата, разница с предыдущим значением.
MD,
        ],
        [
            'level' => 'senior',
            'q' => 'Как масштабировать базу данных? Репликация, шардинг, партиционирование.',
            'source' => 'https://www.postgresql.org/docs/current/high-availability.html',
            'lesson' => 'db/05-design-scale#Масштабирование по порядку',
            'a' => <<<'MD'
Сначала — оптимизация: индексы, запросы, кеш (Redis), пул соединений.

- **Вертикальное масштабирование** — более мощный сервер.
- **Репликация master → replicas** — запись в мастер, чтение с реплик. Проблема: **replication lag**, после записи данные могут не прочитаться с реплики. В Laravel: `read`/`write` подключения и опция `sticky => true` (после записи в запросе читать с мастера).
- **Партиционирование** — одна таблица делится на части внутри одного сервера (по диапазону дат, по хешу). Ускоряет запросы с условием по ключу партиции и удаление старых данных (`DROP PARTITION`).
- **Шардинг** — данные распределяются по разным серверам по ключу (`user_id % N`, consistent hashing). Сложно: кросс-шардовые JOIN и транзакции, ребалансировка.
- **CQRS / отдельные хранилища** — поиск в Elasticsearch/Meilisearch, аналитика в ClickHouse.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое deadlock и как с ним бороться?',
            'source' => 'https://www.postgresql.org/docs/current/explicit-locking.html',
            'lesson' => 'db/04-transactions#Deadlock',
            'a' => <<<'MD'
Deadlock — две транзакции ждут друг друга: T1 заблокировала строку A и ждёт B, T2 заблокировала B и ждёт A. СУБД обнаруживает цикл и откатывает одну из транзакций (ошибка 1213 в MySQL, 40P01 в PostgreSQL).

Как уменьшить вероятность:
- блокировать ресурсы **в одинаковом порядке** (например, сортировать id перед `lockForUpdate`);
- делать транзакции **короткими**, без HTTP-запросов внутри;
- правильные индексы (без индекса `UPDATE ... WHERE` блокирует больше строк);
- **повторять** транзакцию при deadlock: `DB::transaction($fn, attempts: 3)`.

Диагностика: `SHOW ENGINE INNODB STATUS` (секция LATEST DETECTED DEADLOCK), логи PostgreSQL.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Почему OFFSET-пагинация медленная и что такое keyset (cursor) пагинация?',
            'source' => 'https://use-the-index-luke.com/no-offset',
            'lesson' => 'db/03-indexes#Почему OFFSET медленный',
            'a' => <<<'MD'
`LIMIT 20 OFFSET 100000` заставляет БД **прочитать и выбросить** 100 000 строк. Чем дальше страница, тем медленнее. К тому же при вставке новых записей строки «съезжают» между страницами.

**Keyset (seek) пагинация** — продолжаем с последнего увиденного значения:

```sql
SELECT * FROM posts
WHERE id < :last_id
ORDER BY id DESC
LIMIT 20;
```

Работает за счёт индекса, скорость не зависит от номера страницы. Минус — нельзя перейти сразу на страницу N.

В Laravel: `paginate()` (OFFSET + COUNT), `simplePaginate()` (без COUNT), `cursorPaginate()` (keyset, удобно для бесконечной ленты и API).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Зачем нужен Redis в веб-приложении?',
            'source' => 'https://redis.io/docs/latest/develop/data-types/',
            'lesson' => 'db/06-redis#Что это',
            'a' => <<<'MD'
Redis — in-memory хранилище ключ-значение со структурами данных: строки, хеши, списки, множества, sorted sets, streams, HyperLogLog.

Применения:
- **кеш** (с TTL);
- **сессии**;
- **очереди** (драйвер redis, Horizon);
- **rate limiting** (`INCR` атомарен, но пара `INCR` + `EXPIRE` — нет: их объединяют Lua-скриптом или `MULTI`, иначе ключ может остаться без TTL);
- **распределённые блокировки** (`Cache::lock`, `SET NX PX`);
- **рейтинги/лидерборды** (sorted sets);
- **pub/sub** (broadcasting, Reverb при масштабировании);
- счётчики, уникальные посетители.

Важно: данные в памяти, персистентность через RDB/AOF опциональна; для кеша выставлять политику вытеснения (`maxmemory-policy allkeys-lru`) и разделять базы/инстансы для кеша и очередей.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Почему LEFT JOIN иногда ведёт себя как INNER JOIN?',
            'source' => 'https://www.postgresql.org/docs/current/queries-table-expressions.html',
            'lesson' => 'db/01-select#JOIN',
            'origin' => ['Код: задачи по SQL для собеседования', 'https://thecode.media/zadachi-po-sql-dlya-sobesedovaniya/'],
            'a' => <<<'MD'
Потому что условие на **правую** таблицу поставили в `WHERE`, а не в `ON`.

```sql
-- Хотели: все пользователи и их оплаченные заказы. Получили: только пользователей с оплаченными.
SELECT u.name, o.amount
FROM users u
LEFT JOIN orders o ON o.user_id = u.id
WHERE o.status = 'paid';
```

У пользователей без заказов `o.status` равен `NULL`; сравнение `NULL = 'paid'` даёт `NULL`, и `WHERE` выбрасывает строку. Правильно — перенести условие в `ON`:

```sql
SELECT u.name, o.amount
FROM users u
LEFT JOIN orders o ON o.user_id = u.id AND o.status = 'paid';
```

`ON` решает, **какие строки присоединить**, `WHERE` — **какие оставить** в результате.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Почему NOT IN с подзапросом может вернуть пустой результат?',
            'source' => 'https://www.postgresql.org/docs/current/functions-subquery.html',
            'lesson' => 'db/01-select#NULL',
            'origin' => ['Код: задачи по SQL для собеседования', 'https://thecode.media/zadachi-po-sql-dlya-sobesedovaniya/'],
            'a' => <<<'MD'
Если подзапрос вернул хотя бы один `NULL`, `NOT IN` не вернёт **ни одной** строки.

`x NOT IN (1, NULL)` разворачивается в `x <> 1 AND x <> NULL`. Второе сравнение — `NULL` (неизвестно), и всё условие никогда не станет `TRUE`.

```sql
-- у одного заказа user_id = NULL, и запрос вернёт пусто
SELECT * FROM users WHERE id NOT IN (SELECT user_id FROM orders);

-- правильно
SELECT * FROM users u
WHERE NOT EXISTS (SELECT 1 FROM orders o WHERE o.user_id = u.id);
```

`NOT EXISTS` ведёт себя предсказуемо, и планировщик умеет превращать его в anti join. Другие следствия трёхзначной логики: `NULL = NULL` — это `NULL`, а не `TRUE` (используйте `IS NULL` или `IS NOT DISTINCT FROM`); `COUNT(col)` не считает `NULL`, а `COUNT(*)` считает; `SUM` по пустому набору — `NULL`, поэтому нужен `COALESCE(SUM(x), 0)`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что вернёт SUM(a - b), если в одной из колонок есть NULL?',
            'source' => 'https://www.postgresql.org/docs/current/functions-aggregate.html',
            'lesson' => 'db/01-select#NULL',
            'origin' => ['По мотивам твоего прошлого собеса', ''],
            'a' => <<<'MD'
`a - b` с `NULL` даёт `NULL`, а `SUM` такие строки **пропускает**. Запрос не упадёт, но **молча** посчитает неверно: доставка, за которую курьер заплатил комиссию 100 и ничего не заработал (`earned_cents IS NULL`), просто исчезнет из прибыли, хотя это минус 100.

```sql
SELECT COALESCE(SUM(COALESCE(earned_cents, 0) - fee_cents), 0) AS profit_cents
FROM ext_deliveries
WHERE courier_id = 42;
```

Внутренний `COALESCE` чинит отдельные строки, внешний — случай, когда строк нет вообще (`SUM` вернёт `NULL`).

Сильный ответ добавляет: сначала узнать, **что `NULL` означает** в чужой таблице. Если доставка ещё не закончена, её надо исключить (`WHERE finished_at IS NOT NULL`), а не считать нулём.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем отличаются DELETE, TRUNCATE и DROP?',
            'source' => 'https://www.postgresql.org/docs/current/sql-truncate.html',
            'lesson' => 'db/01-select#DELETE, TRUNCATE, DROP',
            'a' => <<<'MD'
- `DELETE` — удаляет **строки** (можно с `WHERE`), срабатывают построчные триггеры. На больших таблицах медленно; в PostgreSQL место освободит `VACUUM`.
- `TRUNCATE` — очищает **всю таблицу** сразу, не перебирая строки. Берёт эксклюзивную блокировку. В PostgreSQL его **можно откатить** в транзакции, в MySQL он делает неявный commit.
- `DROP` — удаляет **саму таблицу** вместе с данными, индексами и правами.

Удалить миллионы старых строк на работающей базе безопаснее **порциями** (по 5–10 тысяч), чтобы не держать долгую транзакцию, а ещё лучше — партиционировать по дате и удалять партицию целиком.
MD,
        ],
    ],
];
