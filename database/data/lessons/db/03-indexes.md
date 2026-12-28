# Индексы и EXPLAIN

## Что такое B-tree

Отсортированное дерево: чтобы найти строку среди миллионов, нужно пройти несколько уровней. Раз данные отсортированы, индекс помогает с `=`, `<`, `>`, `BETWEEN`, `LIKE 'начало%'` (для `LIKE` в PostgreSQL нужна сортировка `C` или класс `text_pattern_ops`), `ORDER BY`, `MIN` и `MAX`.

## Составной индекс

Индекс `(a, b, c)` отсортирован по `a`, внутри — по `b`, внутри — по `c`, как телефонная книга.

- `WHERE a = 1 AND b > 5` — отлично.
- `WHERE b = 5` — обычно плохо: нет первого столбца. PostgreSQL 18 умеет перебирать значения `a` (skip scan), если их мало.
- `WHERE a = 1 AND b > 5 AND c = 3` — диапазон по `b` ограничивает пользу от `c`.

Правило: сначала столбцы с равенством, потом диапазон или сортировка.

```sql
CREATE INDEX orders_user_created ON orders (user_id, created_at DESC);
SELECT id FROM orders WHERE user_id = 1 ORDER BY created_at DESC LIMIT 2;
-- → 7
-- → 3
```

Такой индекс отдаёт сразу отсортированные строки: база прочитает две и остановится.

## Другие виды

| Вид | Когда |
|---|---|
| Частичный `WHERE status = 'new'` | запросы интересует малая часть таблицы |
| По выражению `(lower(email))` | в условии функция |
| Покрывающий `INCLUDE (amount)` | чтобы не ходить в таблицу |
| GIN | `jsonb`, массивы, полнотекстовый поиск, `pg_trgm` |
| BRIN | огромные таблицы, где данные лежат по порядку времени |

## Цена

Каждый индекс замедляет `INSERT` и часть `UPDATE` и занимает место. В проде создавайте через `CREATE INDEX CONCURRENTLY`: обычный блокирует запись. PostgreSQL **не создаёт** индекс на внешний ключ сам, MySQL InnoDB создаёт.

## EXPLAIN

```sql
EXPLAIN (ANALYZE, BUFFERS) SELECT * FROM orders WHERE user_id = 1;
```

`ANALYZE` **выполняет** запрос. Для `DELETE` оборачивайте в `BEGIN ... ROLLBACK`.

Читайте изнутри наружу и ищите:

1. Большую разницу между ожидаемым и реальным `rows`: устарела статистика, нужен `ANALYZE`.
2. `Seq Scan` с огромным `Rows Removed by Filter`.
3. `Nested Loop` с тысячами повторов (`loops`). Время узла указано **на один повтор**.
4. `Sort Method: external merge` — не хватило `work_mem`.

`Seq Scan` не всегда плох: на маленькой таблице или когда нужна большая часть строк, он быстрее.

## Проверь себя

1. Поможет ли индекс `(status, created_at)` запросу только по `created_at`?
2. Почему `WHERE date(created_at) = '2026-01-10'` не использует индекс?
3. Запрос был быстрым, а сегодня стал медленным. Ваши действия?

## Источники

- [Индексы](https://www.postgresql.org/docs/current/indexes.html)
- [EXPLAIN](https://www.postgresql.org/docs/current/using-explain.html)
- [Use The Index, Luke](https://use-the-index-luke.com/)
