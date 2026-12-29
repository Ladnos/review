<?php

return [
    'title' => 'Первый неповторяющийся символ',
    'level' => 'junior',
    'minutes' => 10,
    'source' => 'https://docs.python.org/3/library/collections.html#collections.Counter',
    'lesson' => 'python/02-collections#collections',
    'q' => <<<'MD'
Напишите функцию `first_unique(text)`, которая возвращает первый символ строки, встречающийся в ней ровно один раз. Если такого нет — `None`.

```python
first_unique("swiss")  # "w"
first_unique("aabb")   # None
```

Решение должно работать за O(n).
MD,
    'hints' => ['Сначала посчитайте, сколько раз встречается каждый символ.', 'Второй проход по строке сохраняет порядок.'],
    'rubric' => [
        ['critical', 'Возвращает именно первый по порядку уникальный символ'],
        ['critical', 'Работает за O(n), без `text.count(c)` внутри цикла'],
        ['middle', 'Обрабатывает пустую строку и отсутствие ответа'],
        ['plus', 'Использует `Counter` и `next(..., None)`'],
    ],
    'a' => 'Два прохода: первый считает символы, второй ищет первый со счётчиком 1. Вариант с `text.count(c)` внутри цикла короче, но это O(n²).',
];
