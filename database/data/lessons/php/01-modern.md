# Современный PHP: типы и язык

## Строгие типы

`declare(strict_types=1)` запрещает молча превращать `"5"` в `5` при вызовах **из этого файла**. Без него PHP приводит типы.

```php
var_dump(0 == "a", "1" == "01", null == false, [] == false);
// → bool(false)
// → bool(true)
// → bool(true)
// → bool(true)
```

Первое значение `false` — только с PHP 8, раньше было `true`. Вывод: всегда `===`.

## Что использовать каждый день

```php
enum Status: string
{
    case New = 'new';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Новый',
            self::Paid => 'Оплачен',
        };
    }
}

final readonly class Order
{
    public function __construct(public int $id, public Status $status = Status::New) {}
}

$order = new Order(id: 7);
echo $order->status->label(), PHP_EOL; // → Новый
echo Status::tryFrom('нет такого')?->label() ?? 'неизвестно', PHP_EOL; // → неизвестно
```

- `match` сравнивает строго и бросает `UnhandledMatchError`, если ветки нет.
- `readonly` запрещает менять свойство, но не содержимое объекта внутри него.
- `from` бросает исключение, `tryFrom` возвращает `null`.

## Массивы копируются, объекты — нет

```php
$a = [1];
$b = $a;
$b[] = 2;
$x = new ArrayObject([1]);
$y = $x;
$y[] = 2;
echo count($a), ' ', count($x), PHP_EOL; // → 1 2
```

Массив копируется при записи (copy-on-write): до изменения память общая. Переменная с объектом хранит его идентификатор, поэтому обе смотрят на один объект.

**Ловушка** после `foreach ($items as &$item)`: ссылка живёт и после цикла. Делайте `unset($item)`.

## Ошибки

`Throwable` → `Error` (ошибки программы, `TypeError`) и `Exception` (ожидаемые сбои). `catch (Exception)` не поймает `TypeError`.

## Проверь себя

1. Чем `static::` отличается от `self::`?
2. Чем абстрактный класс отличается от интерфейса?
3. Что делает `__invoke` и где он встречается в Laravel?

## Источники

- [Сравнение типов](https://www.php.net/manual/en/types.comparisons.php)
- [Перечисления](https://www.php.net/manual/en/language.enumerations.php)
