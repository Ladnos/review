# Качество кода: типы, ошибки, статический анализ

## Типы вместо проверок

Чем точнее тип, тем меньше ошибок доживает до запуска. Массив «что-то с ключами» замените объектом:

```php
final readonly class Period
{
    public function __construct(public DateTimeImmutable $from, public DateTimeImmutable $to)
    {
        if ($from > $to) {
            throw new InvalidArgumentException('Начало позже конца');
        }
    }

    public function contains(DateTimeImmutable $moment): bool
    {
        return $moment >= $this->from && $moment < $this->to;
    }
}

$day = new Period(new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-01-02'));
var_dump($day->contains(new DateTimeImmutable('2026-01-02'))); // → bool(false)
```

Неверный `Period` создать нельзя, поэтому остальной код его не проверяет. Берите `DateTimeImmutable`: метод `modify()` у обычного `DateTime` меняет сам объект.

## Исключения

- **Своё исключение на своё событие:** `PaymentDeclined`, а не `Exception('declined')`. Его можно поймать отдельно.
- **Не глотайте.** Пустой `catch` прячет причину. Либо обработайте, либо пробросьте дальше.
- **Сохраняйте причину** третьим аргументом:

```php
try {
    throw new RuntimeException('соединение закрыто');
} catch (RuntimeException $e) {
    $error = new LogicException('Не удалось списать деньги', 0, $e);
    echo $error->getPrevious()->getMessage(), "\n"; // → соединение закрыто
}
```

- Ловите **на границе**: контроллер, команда, обработчик очереди. В середине — только если знаете, что делать.
- Ожидаемый исход, например «купон не найден», часто удобнее вернуть значением.

## PHPStan

Находит ошибки, не запуская код: несуществующий метод, `null` там, где его не ждут, неверный тип.

- Уровни от 0 до 10. В старом проекте начните с низкого и сохраните накопленные ошибки в baseline: новые ошибки уже не пройдут.
- Для Laravel нужен **Larastan**, для Symfony — `phpstan-symfony`.
- Массивы и коллекции описывают в PHPDoc: `list<int>`, `array{id: int, name: string}`, `Collection<int, User>`.

## Обычный набор в CI

| Инструмент | Что делает |
| --- | --- |
| Pint или PHP CS Fixer | Единый стиль |
| PHPStan | Ошибки типов |
| PHPUnit или Pest | Поведение |
| Rector | Автоматическое обновление кода |
| `composer audit` | Известные уязвимости в пакетах |
| Infection | Мутационные тесты: ловят ли тесты ошибку |

Покрытие 90% не значит, что тесты хорошие: строка могла выполниться без единой проверки. Это и показывает мутационное тестирование.

## Проверь себя

1. Чем `DateTimeImmutable` безопаснее `DateTime`?
2. Когда исключение, а когда возвращаемое значение?
3. В проекте 4000 ошибок PHPStan. Как внедрить его и не остановить работу?

## Источники

- [Исключения](https://www.php.net/manual/en/language.exceptions.php)
- [PHPStan: уровни](https://phpstan.org/user-guide/rule-levels)
- [PHPStan: baseline](https://phpstan.org/user-guide/baseline)
- [Infection](https://infection.github.io/guide/)
