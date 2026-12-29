<?php

return [
    'title' => 'Зарабатывают больше своего руководителя',
    'level' => 'junior',
    'minutes' => 10,
    'source' => 'https://www.postgresql.org/docs/current/tutorial-join.html',
    'lesson' => 'db/01-select#JOIN',
    'origin' => ['thecode.media: задачи по SQL для собеседования', 'https://thecode.media/zadachi-po-sql-dlya-sobesedovaniya/'],
    'q' => 'Выведите сотрудников, чья зарплата **строго больше** зарплаты их руководителя: `employee`, `salary`, `manager`, `manager_salary`.',
    'hints' => ['Таблицу можно соединить с самой собой.', 'Нужны ли здесь сотрудники без руководителя?'],
    'rubric' => [
        ['critical', 'Self join с понятными псевдонимами'],
        ['middle', 'Объясняет, почему хватает `INNER JOIN`'],
    ],
    'a' => 'Self join — обычное соединение, просто обе стороны читают одну таблицу. У Анны нет руководителя, сравнивать не с чем, поэтому `INNER JOIN` её правильно отбрасывает.',
];
