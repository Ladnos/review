<?php

return [
    'title' => 'Все подчинённые руководителя',
    'level' => 'middle',
    'minutes' => 20,
    'source' => 'https://www.postgresql.org/docs/current/queries-with.html',
    'lesson' => 'db/02-windows-cte#CTE',
    'origin' => ['thecode.media: задачи по SQL для собеседования', 'https://thecode.media/zadachi-po-sql-dlya-sobesedovaniya/'],
    'q' => 'Выведите всех прямых и непрямых подчинённых Анны (`id = 1`): `id`, `name`, `depth` (1 — прямой подчинённый). Саму Анну не показывать. Сортировка: `depth`, `id`.',
    'hints' => ['`WITH RECURSIVE`: стартовая часть, `UNION ALL`, рекурсивная часть.', 'В рекурсивной части соедините таблицу с уже найденными строками.'],
    'rubric' => [
        ['critical', 'Рекурсивный CTE любой глубины, а не цепочка `JOIN`'],
        ['middle', 'Объясняет, как выполняется рекурсия и когда она остановится'],
        ['middle', 'Говорит, как защититься от цикла в данных: `UNION` не спасёт, если есть `depth`; нужен путь или `CYCLE`'],
        ['plus', 'Называет другие способы хранить дерево: materialized path, `ltree`, closure table'],
    ],
    'a' => 'База берёт стартовые строки, затем снова и снова выполняет рекурсивную часть над строками прошлого шага, пока не получит пустой результат. С циклом в данных запрос не закончится: в PostgreSQL 14+ есть `CYCLE id SET is_cycle USING path`.',
];
