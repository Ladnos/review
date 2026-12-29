<?php

return [
    'title' => 'LRU-кеш',
    'level' => 'middle',
    'minutes' => 30,
    'source' => 'https://docs.python.org/3/library/collections.html#collections.OrderedDict',
    'lesson' => 'algorithms/01-structures#Хеш-таблица',
    'origin' => ['EnigmAI: вопросы Middle PHP backend', 'https://enigmai.ru/prep/backend-php/middle/'],
    'q' => <<<'MD'
Реализуйте класс `LRUCache(capacity)` с методами `get(key, default=None)` и `put(key, value)`. При переполнении вытесняется ключ, к которому **дольше всего не обращались**. Чтение тоже считается обращением. Обе операции — O(1).

Потом объясните, как решить без `OrderedDict`.
MD,
    'hints' => ['`OrderedDict.move_to_end` и `popitem(last=False)` работают за O(1).', 'Без готовой структуры: словарь «ключ → узел» и двусвязный список.'],
    'rubric' => [
        ['critical', '`get` обновляет «свежесть» ключа'],
        ['critical', 'Вытесняется самый давний, а обновление существующего ключа никого не вытесняет'],
        ['middle', 'Обе операции O(1)'],
        ['middle', 'Объясняет решение на словаре и двусвязном списке'],
        ['plus', 'Упоминает потокобезопасность и `functools.lru_cache`'],
    ],
    'a' => 'Словарь даёт поиск за O(1), двусвязный список — перемещение узла в «голову» и удаление «хвоста» за O(1). `OrderedDict` внутри устроен именно так. Частая ошибка — вытеснить элемент при обновлении уже существующего ключа.',
];
