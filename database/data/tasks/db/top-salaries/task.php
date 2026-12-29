<?php

return [
    'title' => 'Топ-3 зарплат в каждом отделе',
    'level' => 'middle',
    'minutes' => 15,
    'source' => 'https://www.postgresql.org/docs/current/tutorial-window.html',
    'lesson' => 'db/02-windows-cte#Три ранга',
    'origin' => ['thecode.media: задачи на оконные функции', 'https://thecode.media/zadachi-sql-okonnye-funkcii/'],
    'q' => 'Выведите сотрудников, чья зарплата входит в три самые высокие **различные** зарплаты отдела: `department`, `employee`, `salary`, `place`. Сотрудников без отдела не показывать. Сортировка: `departments.id`, место, `employees.id`.',
    'hints' => ['Это «топ-N в группе»: `GROUP BY` здесь не поможет.', 'Сколько строк вернёт `ROW_NUMBER`, если двое делят второе место?'],
    'rubric' => [
        ['critical', 'Оконная функция с `PARTITION BY`, фильтр во внешнем запросе'],
        ['critical', 'Выбирает `DENSE_RANK` и объясняет почему'],
        ['plus', 'Говорит, какой индекс уберёт сортировку: `(department_id, salary DESC)`'],
    ],
    'a' => 'Оконные функции вычисляются после `WHERE`, `GROUP BY` и `HAVING`, поэтому фильтровать по ним можно только во внешнем запросе. В некоторых СУБД для этого есть `QUALIFY`, в PostgreSQL и MySQL его нет.',
];
