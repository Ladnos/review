<?php

return [
    'title' => 'Выручка за последние 7 дней',
    'level' => 'middle',
    'minutes' => 20,
    'source' => 'https://www.postgresql.org/docs/current/sql-expressions.html#SYNTAX-WINDOW-FUNCTIONS',
    'lesson' => 'db/02-windows-cte#ROWS или RANGE',
    'origin' => ['thecode.media: задачи на оконные функции', 'https://thecode.media/zadachi-sql-okonnye-funkcii/'],
    'q' => 'Для каждого дня, когда были оплаченные заказы, выведите `day`, `revenue` за день и `week_revenue` — сумму за этот день и шесть предыдущих **календарных** дней. Сортировка по дню.',
    'hints' => ['Сначала сгруппируйте по дням, потом примените окно.', '`ROWS 6 PRECEDING` — это шесть строк, а не шесть дней.'],
    'rubric' => [
        ['critical', 'Окно по календарю: `RANGE BETWEEN INTERVAL \'6 days\' PRECEDING AND CURRENT ROW`'],
        ['critical', 'Понимает, чем `ROWS` отличается от `RANGE`'],
        ['middle', 'Предлагает другой способ: календарь через `generate_series` и `ROWS`'],
    ],
    'a' => 'С `ROWS BETWEEN 6 PRECEDING` мартовский день захватил бы январские заказы: предыдущие строки есть, а предыдущих дней нет. Если календарь заполнен без дыр, `ROWS` и `RANGE` дают одно и то же.',
];
