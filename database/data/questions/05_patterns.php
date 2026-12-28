<?php

return [
    'slug' => 'patterns',
    'name' => 'Паттерны проектирования',
    'questions' => [
        [
            'level' => 'middle',
            'q' => 'Какие паттерны проектирования используются в Laravel?',
            'source' => 'https://laravel.com/docs/13.x/container',
            'a' => <<<'MD'
- **Service Container / Dependency Injection** — `app()`, автосвязывание.
- **Facade** (в Laravel это скорее статический прокси к сервису из контейнера).
- **Active Record** — Eloquent.
- **Builder** — Query Builder, `Mail::to()->cc()->send()`.
- **Chain of Responsibility / Pipeline** — middleware.
- **Observer** — события и слушатели, model observers.
- **Strategy** — драйверы кеша, очередей, файловых систем, mail.
- **Factory** — model factories, `Manager`-классы (`CacheManager::driver()`).
- **Singleton** — `$this->app->singleton()`.
- **Repository** — не встроен, но популярен в проектах.
- **Command** — jobs, artisan-команды.
- **Proxy / Decorator** — `HigherOrderProxy`, кеширующие обёртки.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Объясните паттерн Strategy. Пример на PHP.',
            'source' => 'https://refactoring.guru/design-patterns/strategy',
            'a' => <<<'MD'
Strategy — семейство взаимозаменяемых алгоритмов за общим интерфейсом. Клиент выбирает алгоритм, не меняя свой код. Избавляет от длинных `switch`/`if`.

```php
interface ShippingCalculator {
    public function calculate(Order $order): Money;
}
class CourierShipping implements ShippingCalculator { /* ... */ }
class PickupShipping implements ShippingCalculator { /* ... */ }

class Checkout {
    public function __construct(private ShippingCalculator $shipping) {}
    public function total(Order $o): Money {
        return $o->subtotal()->add($this->shipping->calculate($o));
    }
}
```

В Laravel так устроены драйверы: `Cache::store('redis')`, `Storage::disk('s3')`. Реализация подбирается по конфигу, интерфейс один.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое паттерн Repository? Нужен ли он с Eloquent?',
            'source' => 'https://martinfowler.com/eaaCatalog/repository.html',
            'a' => <<<'MD'
Repository — абстракция над хранилищем, которая выглядит как коллекция доменных объектов: `$users->findByEmail()`, `$users->save($user)`. Бизнес-логика не знает, откуда данные (БД, API, кеш).

**Плюсы:** изоляция логики от ORM, централизация сложных запросов, подмена в тестах.

**Споры вокруг Eloquent:** Eloquent — Active Record, модель уже умеет себя сохранять, а репозиторий, который возвращает Eloquent-модели, абстракцию «протекает». Часто репозиторий превращается в тонкую обёртку `find/all/create` без пользы.

Разумный подход: не делать репозитории «по умолчанию», а вводить их, когда есть сложные запросы, несколько источников данных или нужна чистая доменная модель. Альтернатива для повторяющихся запросов — query scopes и отдельные Query-классы.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое Singleton и почему его называют антипаттерном?',
            'source' => 'https://refactoring.guru/design-patterns/singleton',
            'a' => <<<'MD'
Singleton гарантирует один экземпляр класса и глобальную точку доступа:

```php
final class Config {
    private static ?self $instance = null;
    private function __construct() {}
    public static function get(): self {
        return self::$instance ??= new self();
    }
}
```

Почему критикуют:
- это **глобальное состояние**, скрытые зависимости;
- трудно тестировать (нельзя подменить, состояние переживает тесты);
- нарушает SRP: класс отвечает и за логику, и за свой жизненный цикл.

Лучше: обычный класс, зарегистрированный в контейнере как `singleton()`. Один экземпляр обеспечивает контейнер, а класс получает его через DI. Нюанс: в Octane синглтоны живут между запросами, поэтому в них нельзя хранить данные запроса (для этого есть `scoped()`).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Decorator и чем он отличается от Proxy и Adapter?',
            'source' => 'https://refactoring.guru/design-patterns/decorator',
            'a' => <<<'MD'
Все три оборачивают объект, но с разной целью:

- **Decorator** — тот же интерфейс, **добавляет поведение** (логирование, кеширование, ретраи). Можно наслаивать.
- **Proxy** — тот же интерфейс, **контролирует доступ** (ленивая загрузка, проверка прав, удалённый объект).
- **Adapter** — **другой интерфейс**: приводит чужой API к ожидаемому контракту.

```php
class CachedRates implements RatesProvider {
    public function __construct(private RatesProvider $inner, private Cache $cache) {}
    public function rate(string $cur): float {
        return $this->cache->remember("rate:$cur", 3600, fn () => $this->inner->rate($cur));
    }
}
```

В Laravel декоратор регистрируют через `$this->app->extend(RatesProvider::class, fn ($inner) => new CachedRates($inner, ...))`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Observer? Как он реализован в Laravel?',
            'source' => 'https://laravel.com/docs/13.x/events',
            'a' => <<<'MD'
Observer — объект-субъект оповещает подписчиков о событиях, не зная о них ничего конкретного. Снижает связанность.

В Laravel:
- **События и слушатели:** `OrderPlaced::dispatch($order)`, слушатели `SendConfirmation`, `UpdateStock`. Слушатель может быть `ShouldQueue`.
- **Model events:** `creating`, `created`, `updating`, `saved`, `deleted` и т.д. Обрабатываются через `Observer`-класс (`#[ObservedBy(UserObserver::class)]`) или `static::created(fn ...)` в `booted()`.

Подводные камни: логика размазывается и становится неочевидной; model events **не срабатывают** при массовых операциях `Model::where(...)->update()`; событие внутри транзакции может уйти до коммита (решение: `ShouldDispatchAfterCommit` или `afterCommit`).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Chain of Responsibility и Pipeline?',
            'source' => 'https://laravel.com/docs/13.x/helpers#pipeline',
            'a' => <<<'MD'
**Chain of Responsibility** — запрос проходит по цепочке обработчиков, каждый решает: обработать, передать дальше или прервать.

**Pipeline** в Laravel — реализация этой идеи: middleware HTTP-запроса устроены именно так.

```php
public function handle(Request $request, Closure $next) {
    if (! $request->user()?->isAdmin()) {
        abort(403);          // прерываем цепочку
    }
    $response = $next($request); // передаём дальше
    // можно изменить ответ на обратном пути
    return $response;
}
```

Pipeline можно использовать и для своей логики:

```php
app(Pipeline::class)->send($query)
    ->through([FilterByStatus::class, FilterByDate::class])
    ->thenReturn();
```
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Active Record vs Data Mapper: в чём разница?',
            'source' => 'https://martinfowler.com/eaaCatalog/dataMapper.html',
            'a' => <<<'MD'
**Active Record** (Eloquent, Rails): объект = строка таблицы, сам умеет сохраняться (`$user->save()`). Просто и быстро в разработке, но доменная модель связана с БД, сложно тестировать без базы, модели разбухают.

**Data Mapper** (Doctrine): сущности — обычные PHP-объекты, ничего не знающие о БД; отдельный слой (mapper, EntityManager, Unit of Work) переносит данные между объектами и таблицами. Чище для сложного домена (DDD), но больше кода и порог входа.

Выбор: для CRUD и типичных бизнес-приложений AR удобнее; для сложной предметной области с богатыми инвариантами Data Mapper даёт лучшую изоляцию.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое Factory Method и Abstract Factory?',
            'source' => 'https://refactoring.guru/design-patterns/factory-method',
            'a' => <<<'MD'
Это три разных понятия, и на собеседовании их часто просят различить.

**Простая фабрика (Simple Factory)** — отдельный класс или метод, который по параметру решает, что создать. Это удобный приём, но **не паттерн GoF**:

```php
class NotifierFactory {
    public function make(string $channel): Notifier {
        return match ($channel) {
            'sms' => new SmsNotifier(),
            'mail' => new MailNotifier(),
        };
    }
}
```

**Factory Method (GoF)** — базовый класс описывает общий алгоритм, а **какой объект создать, решает наследник**, переопределяя метод:

```php
abstract class ReportSender {
    abstract protected function createTransport(): Transport; // фабричный метод

    public function send(Report $report): void {
        $this->createTransport()->deliver($report->render());
    }
}
class EmailReportSender extends ReportSender {
    protected function createTransport(): Transport { return new EmailTransport(); }
}
```

**Abstract Factory** — интерфейс для создания **семейства связанных объектов** (например, `UiFactory` создаёт `Button` и `Checkbox` в одном стиле).

Коротко: Factory Method создаёт **один продукт через наследование**, Abstract Factory — **семейство продуктов через композицию** (фабрику передают как объект).

В Laravel: `Manager`-классы (`CacheManager`, `MailManager`) — фабрики драйверов; model factories (`User::factory()->create()`) — генерация тестовых данных.
MD,
        ],
    ],
];
