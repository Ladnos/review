<?php

return [
    'title' => 'Угол между стрелками часов',
    'level' => 'junior',
    'minutes' => 15,
    'source' => 'https://docs.python.org/3/library/functions.html#divmod',
    'lesson' => 'python/01-start#Числа, строки, срезы',
    'origin' => ['Tproger: задания с собеседования на Middle backend (Python)', 'https://tproger.ru/articles/zadanija-s-sobesedovanija-na-poziciju-middle-backend-razrabotchika-s-primerami-na-python/'],
    'q' => <<<'MD'
Напишите `clock_angle(hours, minutes)`: меньший угол в градусах между часовой и минутной стрелками. Часы могут прийти в формате 0–23. При неверном времени бросьте `ValueError`.

```python
clock_angle(3, 0)    # 90
clock_angle(12, 30)  # 165
```
MD,
    'hints' => ['Часовая стрелка движется и внутри часа: на 0,5° за минуту.', 'Меньший угол — это `min(d, 360 - d)`.'],
    'rubric' => [
        ['critical', 'Учитывает движение часовой стрелки внутри часа'],
        ['critical', 'Возвращает меньший из двух углов'],
        ['middle', 'Проверяет входные данные'],
        ['plus', 'Проговаривает крайние случаи до написания кода'],
    ],
    'a' => 'Минутная проходит 6° в минуту, часовая — 30° в час плюс 0,5° в минуту. Задача проверяет не математику, а аккуратность: большинство забывает, что в 12:30 часовая стрелка уже не на 12.',
];
