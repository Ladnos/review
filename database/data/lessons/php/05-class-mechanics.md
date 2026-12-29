# Классы PHP изнутри: static, магия, трейты

## self, static и parent

Все три слова обозначают класс, но выбирают его в разное время.

- `self` — класс, **в котором написан этот код**. Решается при разборе файла.
- `static` — класс, **у которого вызвали метод**. Решается во время вызова, отсюда название «позднее статическое связывание».
- `parent` — родитель класса, в котором написан код.

```php
class Model
{
    public static function make(): static
    {
        return new static;
    }

    public static function makeSelf(): self
    {
        return new self;
    }
}
class User extends Model {}
echo get_class(User::make()), ' ', get_class(User::makeSelf()), PHP_EOL; // → User Model
```

Без `static` не было бы Eloquent: метод `find()` написан один раз в `Model`, а `User::find(1)` возвращает именно `User`.

## Магические методы

PHP вызывает их сам, когда происходит что-то особенное. Имя начинается с двух подчёркиваний.

| Метод | Когда |
| --- | --- |
| `__construct`, `__destruct` | объект создан и уничтожен |
| `__get`, `__set`, `__isset`, `__unset` | обратились к недоступному свойству |
| `__call`, `__callStatic` | вызвали недоступный метод |
| `__toString` | объект понадобился как строка |
| `__invoke` | объект вызвали как функцию |
| `__clone` | сразу после `clone`, уже на копии |
| `__serialize`, `__unserialize` | объект превращают в строку и обратно |

```php
class Row
{
    /** @param array<string, mixed> $data */
    public function __construct(private array $data) {}

    public function __get(string $name): mixed
    {
        return $this->data[$name] ?? null;
    }

    public function __call(string $name, array $arguments): string
    {
        return $name.'('.implode(', ', $arguments).')';
    }
}
$row = new Row(['email' => 'a@b.c']);
echo $row->email, ' ', $row->whereCity('Казань'), PHP_EOL; // → a@b.c whereCity(Казань)
```

Так Eloquent отдаёт колонку как свойство (`__get`), а фасад превращает `Cache::get()` в вызов объекта из контейнера (`__callStatic`). `__invoke` есть у контроллеров с одним действием и у middleware.

**Цена магии:** редактор и PHPStan не видят таких методов, опечатка в имени не даёт ошибки, а поиск по коду ничего не находит. В своём коде пишите обычные методы.

## Трейты

Трейт — кусок класса, который PHP **вставляет** в другой класс при компиляции. Нужен потому, что родитель у класса только один.

```php
trait HasSlug
{
    abstract protected function slugSource(): string;

    public function slug(): string
    {
        return strtolower(str_replace(' ', '-', $this->slugSource()));
    }
}
class Post
{
    use HasSlug;

    public function __construct(private string $title) {}

    protected function slugSource(): string
    {
        return $this->title;
    }
}
echo (new Post('Hello World'))->slug(), PHP_EOL; // → hello-world
```

Абстрактный метод здесь честно говорит, чего трейт ждёт от класса. Без него трейт молча обратился бы к `$this->title`, и зависимость нашлась бы только при падении.

Два трейта с одинаковым методом дают ошибку. Её решают словами `insteadof` (чей метод взять) и `as` (под каким именем сохранить второй).

**Проблемы трейтов:** скрытые зависимости, трудно тестировать отдельно, и это не тип: `$post instanceof HasSlug` не сработает. Если у куска кода есть свои зависимости или настройки, сделайте отдельный класс и передайте его в конструктор. Маленький общий кусок вроде `SoftDeletes` — хороший трейт.

## Проверь себя

1. Что вернёт `static::class` в методе родителя, вызванном у наследника?
2. Почему опечатка в имени колонки у модели Eloquent не даёт ошибки?
3. Когда трейт лучше заменить отдельным классом?

## Источники

- [Позднее статическое связывание](https://www.php.net/manual/en/language.oop5.late-static-bindings.php)
- [Магические методы](https://www.php.net/manual/en/language.oop5.magic.php)
- [Трейты](https://www.php.net/manual/en/language.oop5.traits.php)
