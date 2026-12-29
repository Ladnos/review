<?php

return [
    'title' => 'Все кнопки делают одно и то же',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 7,
    'source' => 'https://docs.python.org/3/faq/programming.html#why-do-lambdas-defined-in-a-loop-with-different-values-all-return-the-same-result',
    'lesson' => 'python/03-functions#Замыкание',
    'q' => <<<'MD'
Для каждой скидки собирают функцию расчёта цены. Какую ни вызови, получается скидка 30%.

{{starter}}

Скажите вслух: что пойдёт не так, на каких данных и как это исправить. Потом почините заготовку и запустите тесты.
MD,
    'hints' => ['Когда функция читает `percent`: при создании или при вызове?', 'Чему равен `percent` после окончания цикла?'],
    'rubric' => [
        ['critical', 'Замыкание хранит переменную, а не её значение: к моменту вызова `percent` равен последнему'],
        ['critical', 'Исправляет: аргумент по умолчанию `percent=percent`, `functools.partial` или отдельная функция'],
        ['middle', 'Сравнивает с PHP: там `use ($x)` и `fn` копируют значение сразу'],
    ],
    'a' => <<<'MD'
Функция запоминает не число, а **переменную** `percent`. Она одна на весь цикл, и после него равна 30. Python читает её в момент вызова.

`functools.partial(apply, percent)` или `lambda price, percent=percent: ...` фиксируют значение при создании.

После PHP это сбивает: там `function () use ($x)` и `fn` копируют значение сразу. В JavaScript `let` в `for` создаёт новую переменную на каждом шаге, а `var` ведёт себя как Python.
MD,
];
