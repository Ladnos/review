<?php

return [
    'title' => 'Дата заказа уехала',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 7,
    'source' => 'https://www.php.net/manual/en/class.datetimeimmutable.php',
    'lesson' => 'php/01-modern#Массивы копируются, объекты — нет',
    'q' => <<<'MD'
Заказ хранит дату создания и показывает срок доставки. После открытия карточки дата создания сдвигается на три дня, а при повторном вызове — ещё на три.

{{starter}}

Скажите вслух: что пойдёт не так, на каких данных и как это исправить. Потом почините заготовку и запустите тесты.
MD,
    'hints' => ['Что возвращает `DateTime::modify` и что происходит с самим объектом?', 'Объекты передаются по дескриптору: у заказа и у метода одна и та же дата.'],
    'rubric' => [
        ['critical', '`DateTime::modify` меняет сам объект, а не возвращает новый'],
        ['critical', 'Исправляет на `DateTimeImmutable` или копию через `clone`'],
        ['middle', 'Знает про Laravel: `Carbon` изменяемый, есть `CarbonImmutable` и cast `immutable_datetime`'],
    ],
    'a' => <<<'MD'
`DateTime` изменяемый. `modify()` меняет объект и возвращает **его же**, поэтому `$order->createdAt` уезжает вместе с результатом. `readonly` не спасает: он запрещает заменить объект в свойстве, а не изменить его изнутри.

`clone` перед изменением чинит одно место. `DateTimeImmutable` убирает весь класс ошибок.

В Laravel `now()` и даты моделей по умолчанию — изменяемый `Carbon`: `$order->created_at->addDays(3)` испортит модель. Помогают `->copy()`, cast `immutable_datetime` или `Date::use(CarbonImmutable::class)`.
MD,
];
