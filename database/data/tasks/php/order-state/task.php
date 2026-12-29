<?php

return [
    'title' => 'Статусы заказа: enum и переходы',
    'level' => 'middle',
    'minutes' => 25,
    'source' => 'https://www.php.net/manual/en/language.enumerations.php',
    'lesson' => 'php/01-modern#Что использовать каждый день',
    'q' => <<<'MD'
В проекте статус заказа меняют строкой где угодно: `$order->status = 'shiped'`. Опечатка дошла до базы, а отменённый заказ однажды отправили.

Сделайте enum и класс заказа:

- `new → paid → shipped → delivered`;
- отменить можно из `new` и `paid`;
- `delivered` и `cancelled` — конечные.

```php
$order = new Order;                       // статус New
$order->moveTo(OrderStatus::Paid);
$order->moveTo(OrderStatus::Delivered);   // DomainException
$order->history();                        // [OrderStatus::New, OrderStatus::Paid]
```

Значения enum для базы: `new`, `paid`, `shipped`, `delivered`, `cancelled`. У enum должны быть методы `canMoveTo(OrderStatus $next): bool` и `isFinal(): bool`.
MD,
    'hints' => ['Правила переходов удобно описать через `match` в enum.', '`isFinal` — это «нет ни одного разрешённого перехода».'],
    'rubric' => [
        ['critical', 'Недопустимый переход бросает исключение, статус не меняется'],
        ['critical', 'Правила в одном месте, а не в `if` по проекту'],
        ['middle', 'Backed enum и объяснение, как он попадёт в базу: cast в Eloquent, `enumType` в Doctrine'],
        ['middle', 'Говорит о гонке: два процесса меняют статус одновременно'],
        ['plus', 'Сравнивает с паттерном State'],
    ],
    'a' => <<<'MD'
`match` без `default` полезен: добавите новый статус — PHPStan и `UnhandledMatchError` напомнят про его переходы.

В базе гонку закрывает условное обновление: `UPDATE orders SET status = 'shipped' WHERE id = ? AND status = 'paid'`. Ноль изменённых строк означает, что кто-то успел раньше. Паттерн State нужен, когда у статусов разное **поведение**, а не только разные переходы.
MD,
];
