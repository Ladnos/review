# SELECT, JOIN, GROUP BY без ошибок

Все примеры работают на учебной базе из раздела «Задания» (файл `schema.sql`).

## Как запустить PostgreSQL

```bash
docker run --name trainer-db -e POSTGRES_PASSWORD=secret -p 5433:5432 -d postgres:18
docker cp database/data/tasks/db/schema.sql trainer-db:/schema.sql
docker exec -it trainer-db psql -U postgres -f /schema.sql
docker exec -it trainer-db psql -U postgres
```

## Порядок выполнения

Пишем `SELECT` первым, а выполняется он почти последним:

`FROM и JOIN → WHERE → GROUP BY → HAVING → SELECT и окна → DISTINCT → ORDER BY → LIMIT`

Отсюда понятны три правила:

- псевдоним из `SELECT` недоступен в `WHERE`;
- агрегат в `WHERE` нельзя, для него есть `HAVING`;
- оконную функцию фильтруют только снаружи, в подзапросе.

## JOIN

```sql
SELECT count(*) FROM users u JOIN orders o ON o.user_id = u.id;
-- → 9
SELECT count(*) FROM users u LEFT JOIN orders o ON o.user_id = u.id;
-- → 11
```

Заказов 10, один из них гостевой, он ни к кому не присоединился: 9 строк. `LEFT JOIN` добавил двух пользователей без заказов.

**Главная ловушка:** соединение «один ко многим» размножает строки. Сумма после двух таких соединений завышена. Сначала агрегируйте в подзапросе, потом соединяйте.

**Вторая ловушка:** условие на правую таблицу в `WHERE` превращает `LEFT JOIN` в `INNER JOIN`. Держите его в `ON`.

| Вид | Что остаётся |
| --- | --- |
| `INNER JOIN` | только пары, которые совпали |
| `LEFT JOIN` | все строки слева, справа — совпадение или `NULL` |
| `RIGHT JOIN` | то же, но главная таблица справа |
| `FULL JOIN` | все строки обеих таблиц; в MySQL его нет |
| `CROSS JOIN` | каждая строка с каждой |

Таблицу соединяют и саму с собой: сотрудник и его руководитель лежат в одной таблице. «Пользователи без заказов» — это `LEFT JOIN` и `WHERE o.id IS NULL`.

Покажем вторую ловушку на данных. Нужны **все** пользователи и число их оплаченных заказов:

```sql
SELECT count(DISTINCT u.id) FROM users u LEFT JOIN orders o ON o.user_id = u.id WHERE o.status = 'paid';
-- → 3
SELECT count(DISTINCT u.id) FROM users u LEFT JOIN orders o ON o.user_id = u.id AND o.status = 'paid';
-- → 6
```

У человека без заказов `o.status` равен `NULL`, сравнение даёт `NULL`, и `WHERE` выбрасывает строку. `ON` решает, **что присоединить**, `WHERE` — **что оставить**.

## NULL

`NULL` — это «неизвестно». Любое сравнение с ним даёт `NULL`, а не истину.

```sql
SELECT count(*), count(city), count(DISTINCT city) FROM users;
-- → 6,5,2
SELECT count(*) FROM users WHERE city <> 'Москва';
-- → 2
```

Пользователь без города не попал во второй результат. Если он нужен: `city IS DISTINCT FROM 'Москва'`.

**`NOT IN` и один NULL.** `x NOT IN (1, NULL)` означает `x <> 1 AND x <> NULL`. Второе условие никогда не истинно, поэтому не вернётся **ни одной** строки:

```sql
SELECT count(*) FROM users WHERE id NOT IN (SELECT user_id FROM orders);
-- → 0
SELECT count(*) FROM users u WHERE NOT EXISTS (SELECT 1 FROM orders o WHERE o.user_id = u.id);
-- → 2
```

Берите `NOT EXISTS`: он ведёт себя предсказуемо.

**NULL внутри суммы.** `a - b` с `NULL` даёт `NULL`, а `SUM` такие строки пропускает. Запрос не упадёт, но посчитает неверно:

```sql
SELECT sum(earned - fee), sum(coalesce(earned, 0) - fee) FROM (VALUES (500, 100), (NULL, 100)) AS t(earned, fee);
-- → 400,300
```

Сумма по пустому набору — тоже `NULL`, поэтому снаружи ставят ещё один `COALESCE(..., 0)`. Но сначала узнайте, что `NULL` значит в этой таблице. Если доставка просто не закончена, её исключают, а не считают нулём.

## GROUP BY и HAVING

```sql
SELECT status, count(*) AS total, sum(amount) AS amount
FROM orders
GROUP BY status
HAVING count(*) > 1
ORDER BY total DESC;
-- → paid,6,10600.00
-- → cancelled,3,1700.00
```

`WHERE` отбирает строки до группировки, `HAVING` — группы после неё.

## DELETE, TRUNCATE, DROP

- `DELETE` удаляет **строки**, можно с `WHERE`, работают построчные триггеры. На большой таблице долго.
- `TRUNCATE` очищает **всю таблицу** сразу, под полной блокировкой. PostgreSQL может его откатить, MySQL — нет.
- `DROP` удаляет **саму таблицу** с индексами и правами.

Миллион старых строк на живой базе удаляют порциями по несколько тысяч, чтобы не держать долгую транзакцию. Если чистить приходится регулярно, таблицу делят на части по дате и выбрасывают часть целиком.

## Проверь себя

1. Чем `count(*)` отличается от `count(column)`?
2. Почему `NOT IN` с подзапросом опасен?
3. Чем `UNION` отличается от `UNION ALL` и что быстрее?

## Источники

- [Табличные выражения](https://www.postgresql.org/docs/current/queries-table-expressions.html)
- [SELECT](https://www.postgresql.org/docs/current/sql-select.html)
- [NULL и подзапросы](https://www.postgresql.org/docs/current/functions-subquery.html)
- [TRUNCATE](https://www.postgresql.org/docs/current/sql-truncate.html)
