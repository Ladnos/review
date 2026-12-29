<?php

return [
    'title' => 'Value object «Деньги»',
    'level' => 'middle',
    'minutes' => 30,
    'source' => 'https://www.php.net/manual/en/language.oop5.basic.php#language.oop5.basic.class.readonly',
    'lesson' => 'php/01-modern#Что использовать каждый день',
    'q' => <<<'MD'
Напишите неизменяемый класс `Money`:

```php
$price = new Money(1000, 'RUB');         // 10 рублей, храним копейки
$price->add(new Money(250, 'RUB'));      // новый объект: 1250
$price->equals(new Money(1000, 'RUB'));  // true
$price->allocate(3);                     // [334, 333, 333] — массив Money
```

- Сложение разных валют бросает `InvalidArgumentException`.
- `allocate(n)` делит сумму на `n` частей без потери копеек: лишние достаются первым. При `n < 1` — `InvalidArgumentException`.
- Сумма не бывает отрицательной.
MD,
    'hints' => ['`final readonly class` доступен с PHP 8.2.', '`intdiv` и `%` дают базовую часть и остаток.'],
    'rubric' => [
        ['critical', 'Деньги хранятся целым числом, а не `float`'],
        ['critical', 'Методы возвращают новый объект и не меняют текущий'],
        ['critical', 'При делении сумма частей равна исходной'],
        ['middle', 'Проверка в конструкторе: невалидный объект создать нельзя'],
        ['plus', 'Объясняет, чем value object отличается от entity'],
    ],
    'a' => '`0.1 + 0.2 !== 0.3`: у `float` нет точного представления большинства десятичных дробей, поэтому деньги хранят в минимальных единицах. Value object сравнивают по значению, а entity — по идентификатору.',
];
