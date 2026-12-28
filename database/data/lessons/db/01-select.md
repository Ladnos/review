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

## NULL

`NULL` — это «неизвестно». Любое сравнение с ним даёт `NULL`, а не истину.

```sql
SELECT count(*), count(city), count(DISTINCT city) FROM users;
-- → 6,5,2
SELECT count(*) FROM users WHERE city <> 'Москва';
-- → 2
```

Пользователь без города не попал во второй результат. Если он нужен: `city IS DISTINCT FROM 'Москва'`.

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

## Проверь себя

1. Чем `count(*)` отличается от `count(column)`?
2. Почему `NOT IN` с подзапросом опасен?
3. Чем `UNION` отличается от `UNION ALL` и что быстрее?

## Источники

- [Табличные выражения](https://www.postgresql.org/docs/current/queries-table-expressions.html)
- [SELECT](https://www.postgresql.org/docs/current/sql-select.html)
