# CTE и оконные функции

## CTE

`WITH` даёт имя подзапросу. Запрос читается сверху вниз, а не изнутри наружу. С PostgreSQL 12 простой CTE, который используется один раз, встраивается в основной запрос и ничего не стоит.

## Окно

Оконная функция считает по группе строк, но **не схлопывает** их.

```sql
SELECT id, amount,
       sum(amount) OVER (ORDER BY created_at) AS running,
       row_number() OVER (PARTITION BY user_id ORDER BY created_at) AS n
FROM orders
WHERE user_id = 1 AND status = 'paid'
ORDER BY created_at;
-- → 1,1000.00,1000.00,1
-- → 2,2000.00,3000.00,2
-- → 7,1500.00,4500.00,3
```

- `PARTITION BY` делит на группы.
- `ORDER BY` внутри окна задаёт порядок и включает нарастающий итог.

## Три ранга

```sql
SELECT name, salary,
       row_number() OVER w AS rn,
       rank() OVER w AS r,
       dense_rank() OVER w AS dr
FROM employees
WHERE department_id = 1
WINDOW w AS (ORDER BY salary DESC)
ORDER BY salary DESC, id;
-- → Анна,300000,1,1,1
-- → Борис,250000,2,2,2
-- → Вера,250000,3,2,2
-- → Глеб,180000,4,4,3
-- → Дина,150000,5,5,4
```

- «Ровно три человека» — `row_number`.
- «Три самых высоких зарплаты» — `dense_rank`.
- «Место, как в спорте» — `rank`.

У Бориса и Веры зарплата одинаковая, поэтому `row_number` между ними не определён: добавляйте `id` в сортировку окна.

## Соседние строки

`lag(x)` — прошлая строка, `lead(x)` — следующая. Так считают прирост к прошлому месяцу и паузы между событиями.

## ROWS или RANGE

Рамка по умолчанию при `ORDER BY` — `RANGE BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW`. `RANGE` включает **все строки с тем же значением** сортировки, поэтому при одинаковых датах нарастающий итог прыгает сразу на несколько строк. Нужна построчная сумма — пишите `ROWS`.

По этой же причине `last_value` без явной рамки возвращает текущую строку, а не последнюю.

## Шаблоны, которые стоит знать наизусть

1. Топ-N в группе: ранг в подзапросе, фильтр снаружи.
2. Первая запись в группе: `row_number() = 1` или `DISTINCT ON`.
3. Серии подряд: дата минус `row_number()`.
4. Нарастающий итог и скользящее среднее.

## Проверь себя

1. Можно ли написать `WHERE row_number() OVER (...) = 1`?
2. Чем окно отличается от `GROUP BY`?
3. Напишите по памяти «второй по величине заказ каждого пользователя».

## Источники

- [Учебник по окнам](https://www.postgresql.org/docs/current/tutorial-window.html)
- [CTE](https://www.postgresql.org/docs/current/queries-with.html)
