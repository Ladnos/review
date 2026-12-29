<?php

return [
    'title' => 'Первый оплаченный заказ пользователя',
    'level' => 'middle',
    'minutes' => 15,
    'source' => 'https://www.postgresql.org/docs/current/sql-select.html#SQL-DISTINCT',
    'lesson' => 'db/02-windows-cte#Шаблоны, которые стоит знать наизусть',
    'origin' => ['thecode.media: задачи на оконные функции', 'https://thecode.media/zadachi-sql-okonnye-funkcii/'],
    'q' => 'Для каждого пользователя с оплаченными заказами найдите самый первый: `user_id`, `order_id`, `amount`, `days` — сколько календарных дней прошло от даты регистрации до даты заказа. Сортировка по `user_id`.',
    'hints' => ['В PostgreSQL есть `DISTINCT ON`.', 'Универсальный способ — `ROW_NUMBER() ... = 1`.', 'Разность двух `date` — целое число дней.'],
    'rubric' => [
        ['critical', 'Сумма берётся из той же строки, что и минимальная дата, а не через отдельный `MIN(amount)`'],
        ['critical', 'Сортировка однозначна: при равном времени решает `id`'],
        ['middle', 'Знает и `DISTINCT ON`, и вариант для других СУБД'],
        ['plus', 'Предлагает индекс `(user_id, created_at, id) WHERE status = \'paid\'`'],
    ],
    'a' => '`DISTINCT ON (user_id)` оставляет первую строку каждой группы, поэтому `ORDER BY` обязан начинаться с `user_id`, а дальше задаёт, какая строка первая. Частая ошибка — `MIN(created_at), MIN(amount)` с `GROUP BY`: значения окажутся из разных заказов.',
];
