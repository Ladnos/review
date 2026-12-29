<?php

return [
    'title' => 'Свой конвейер middleware',
    'level' => 'middle',
    'minutes' => 30,
    'source' => 'https://laravel.com/docs/13.x/middleware',
    'lesson' => 'patterns/02-behaviour#Chain of Responsibility и Pipeline',
    'q' => <<<'MD'
Middleware в Laravel — это «луковица»: каждый слой может сделать что-то до и после следующего. Реализуйте её сами:

```php
/** @param list<callable(mixed, callable): mixed> $middleware */
function pipeline(array $middleware, callable $handler): callable
```

```php
$log = fn ($request, $next) => 'до '.$next($request).' после';
pipeline([$log], fn ($r) => $r)('X'); // "до X после"
```

- Слои выполняются в порядке массива.
- Слой может не вызвать `$next` и вернуть ответ сам.
- С пустым массивом сразу работает обработчик.
MD,
    'hints' => ['Каждый слой оборачивает следующий. С какого конца собирать?', '`array_reduce` по перевёрнутому массиву.'],
    'rubric' => [
        ['critical', 'Правильный порядок «до» и «после»'],
        ['critical', 'Слой может прервать цепочку'],
        ['middle', 'Объясняет, почему массив переворачивают'],
        ['plus', 'Узнаёт шаблон: Chain of Responsibility, близкий к Decorator'],
    ],
    'a' => 'Сборка идёт изнутри наружу: сначала обработчик, вокруг него последний слой, потом предпоследний. Поэтому список переворачивают. Именно так устроен `Illuminate\Pipeline\Pipeline`.',
];
