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

Правила сравнения через `==`, которые стоит помнить: две числовые строки сравниваются как числа (`"1" == "01"`), `null` равен `false`, пустой строке и пустому массиву, а число с нечисловой строкой с PHP 8 сравнивается как строки. Функции `in_array` и `array_search` по умолчанию тоже сравнивают нестрого, поэтому передавайте третий аргумент `true`.

**Чей файл решает.** Режим `strict_types` действует на вызовы, которые **написаны в этом файле**, а не на функции, которые в нём объявлены. Если ваша функция ждёт `int`, а её зовут `f('5')` из файла без строгого режима, PHP приведёт строку к числу. Для возвращаемого значения важен файл, где функция объявлена. Одно послабление есть и в строгом режиме: `int` можно передать туда, где ждут `float`.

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

**Два вида enum.** У `enum Suit { case Hearts; }` нет значения, это *pure enum*. У `enum Status: string` каждому варианту соответствует строка или число, это *backed enum*: его хранят в базе и получают обратно через `from` и `tryFrom`. Список вариантов обоих видов даёт `cases()`. Enum может иметь методы, константы и реализовывать интерфейс, но не может хранить изменяемое состояние. В Laravel enum указывают в `casts()` модели и в правиле `Rule::enum(Status::class)`.

**Как меняют readonly-объект.** Свойство записывают один раз и только изнутри класса, повторная запись бросает `Error`. Поэтому «изменение» возвращает новый объект: через `new self(...)`, а с PHP 8.5 — `clone($this, ['id' => 8])`. Класс `readonly` (8.2) делает такими все свойства сразу. Это основа для DTO и Value Object.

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

```php
function divide(int $a, int $b): string
{
    try {
        return (string) intdiv($a, $b);
    } catch (DivisionByZeroError $e) {
        return 'на ноль нельзя';
    } finally {
        echo 'готово; ';
    }
}
echo divide(6, 3), PHP_EOL; // → готово; 2
echo divide(1, 0), PHP_EOL; // → готово; на ноль нельзя
```

`finally` выполняется всегда, даже если в `try` уже был `return`. `DivisionByZeroError` — наследник `Error`, поэтому `catch (Exception)` его бы пропустил.

Старые предупреждения (warning, notice) — не исключения. Их перехватывает `set_error_handler`, и Laravel превращает их в `ErrorException`. Общую обработку исключений в Laravel настраивают в одном месте: `withExceptions` в `bootstrap/app.php`.

## Проверь себя

1. Чем `static::` отличается от `self::`?
2. Чем абстрактный класс отличается от интерфейса?
3. Что делает `__invoke` и где он встречается в Laravel?

## Источники

- [Сравнение типов](https://www.php.net/manual/en/types.comparisons.php)
- [Перечисления](https://www.php.net/manual/en/language.enumerations.php)
