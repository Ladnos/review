# Паттерны: создать и соединить объекты

## Зачем паттерны и какие они бывают

Паттерн — название для решения, которое программисты находили много раз. Польза в общем языке: «сделаем декоратор» короче, чем десять минут объяснений. Начинают всегда с проблемы, а не с желания применить паттерн.

Книга «банды четырёх» (GoF) делит их на три группы:

- **Порождающие** — как создавать: Factory Method, Abstract Factory, Builder, Singleton.
- **Структурные** — как соединять: Adapter, Decorator, Proxy, Facade, Composite.
- **Поведенческие** — как взаимодействовать: Strategy, State, Observer, Command, Chain of Responsibility, Template Method.

На собеседовании ценят историю: «был `switch` на 200 строк, заменил на Strategy, новый способ доставки теперь один класс».

## Фабрики: простая, Factory Method, Abstract Factory

**Простая фабрика** — метод, который по параметру решает, что создать. Удобно, но в книге GoF её нет.

```php
interface Notifier
{
    public function name(): string;
}
final class Mail implements Notifier
{
    public function name(): string
    {
        return 'письмо';
    }
}
final class Sms implements Notifier
{
    public function name(): string
    {
        return 'смс';
    }
}
function notifier(string $channel): Notifier
{
    return match ($channel) {
        'mail' => new Mail,
        'sms' => new Sms,
    };
}
echo notifier('sms')->name(), PHP_EOL; // → смс
```

**Factory Method** — общий алгоритм в родителе, а **какой объект создать, решает наследник**. `ReportSender::send()` всегда собирает отчёт и отправляет, а `createTransport()` у наследника возвращает почту или FTP.

**Abstract Factory** — объект, который создаёт **семейство** подходящих друг к другу вещей. Фабрика тёмной темы даёт тёмную кнопку и тёмное поле, и перепутать их нельзя.

Запомнить: Factory Method — один продукт через наследование, Abstract Factory — семейство продуктов через переданный объект.

В Laravel `CacheManager::driver('redis')` — фабрика драйверов, а `User::factory()` делает тестовые данные.

## Builder

Собирает сложный объект **по шагам**, а в конце выдаёт готовый. Вы пользуетесь им каждый день: `where()`, `orderBy()`, `limit()` и в конце `get()`.

Отличие от фабрики: фабрика отвечает на вопрос «**какой** класс создать?», Builder — «**из чего** собрать?».

Свой Builder нужен, когда частей много, они необязательны и перед сборкой надо что-то проверить. Если параметров просто много, в PHP 8 хватит именованных аргументов: `new Report(from: $a, to: $b, currency: 'RUB')`.

## Singleton

Один экземпляр на программу и глобальный доступ: приватный конструктор и статический метод `Config::get()`.

Критикуют второе свойство, а не первое. Глобальный доступ прячет зависимости, мешает подменить объект в тесте, а состояние переходит из теста в тест. Класс ещё и сам управляет своим временем жизни.

Один экземпляр нужен часто, и его даёт контейнер: `$this->app->singleton(Rates::class)`. Класс остаётся обычным и приходит через конструктор. Под Octane такой объект живёт между запросами, поэтому данные пользователя в нём хранить нельзя: для этого есть `scoped()`.

## Adapter, Decorator, Proxy, Facade

Все оборачивают другой объект. Спросите: **зачем обёртка и меняется ли интерфейс?**

| Паттерн | Интерфейс | Зачем |
| --- | --- | --- |
| Adapter | другой: тот, что нужен нам | подогнать чужой класс |
| Decorator | тот же | добавить поведение: кеш, лог, повтор |
| Proxy | тот же | управлять доступом: права, ленивая загрузка |
| Facade | новый, простой | спрятать сложную подсистему |

```php
interface Rates
{
    public function rate(string $currency): float;
}
final class ApiRates implements Rates
{
    public function rate(string $currency): float
    {
        echo '[запрос в сеть] ';

        return 91.5;
    }
}
final class CachedRates implements Rates
{
    private array $cache = [];

    public function __construct(private Rates $inner) {}

    public function rate(string $currency): float
    {
        return $this->cache[$currency] ??= $this->inner->rate($currency);
    }
}
$rates = new CachedRates(new ApiRates);
echo $rates->rate('USD'), ' ';
echo $rates->rate('USD'), PHP_EOL; // → [запрос в сеть] 91.5 91.5
```

Тот, кто пользуется курсом, про кеш не знает. Поверх можно надеть ещё один декоратор, например с логом. В Laravel обёртку подключают через `$this->app->extend(Rates::class, fn ($inner) => new CachedRates($inner))`.

**Зачем оборачивать чужой SDK.** Поставщика меняют в одном классе. Чужие исключения превращаются в ваши: `PaymentFailed`. В тестах подставляют заглушку. Таймауты и повторы лежат в одном месте. Условие: интерфейс придуман под ваш проект, а не списан с SDK.

«Фасады» Laravel — другое: статический вход к объекту из контейнера.

## Composite

Один объект и группа отвечают на **один интерфейс**, поэтому вызывающий код их не различает. Условие скидки «сумма больше 1000» и условие «все из списка» имеют один метод `passes()`. Группа внутри себя просто обходит детей, и дети тоже могут быть группами.

Примеры: меню и категории, права, условия скидок, отправка уведомления сразу в несколько каналов. Признак: в данных дерево, а в коде то и дело `if (is_array($item))`.

## Проверь себя

1. Обёртка пишет в лог каждый вызов SDK, методы те же. Какой это паттерн?
2. Чем `singleton()` в контейнере лучше класса-одиночки?
3. Когда Builder заменяют именованные аргументы?

## Источники

- [Каталог паттернов](https://refactoring.guru/ru/design-patterns/catalog)
- [Декоратор](https://refactoring.guru/ru/design-patterns/decorator)
- [Компоновщик](https://refactoring.guru/ru/design-patterns/composite)
- [Контейнер Laravel: extend](https://laravel.com/docs/13.x/container#extending-bindings)
