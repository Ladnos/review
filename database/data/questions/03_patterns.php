<?php

return [
    'slug' => 'patterns',
    'name' => 'Паттерны проектирования',
    'questions' => [
        [
            'level' => 'middle',
            'q' => 'Какие паттерны проектирования используются в Laravel?',
            'source' => 'https://laravel.com/docs/13.x/container',
            'lesson' => 'patterns/03-in-practice#Где паттерны прячутся в Laravel',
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
            'lesson' => 'patterns/02-behaviour#Strategy',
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
            'lesson' => 'patterns/03-in-practice#Repository и споры вокруг него',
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
            'lesson' => 'patterns/01-create-connect#Singleton',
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
            'lesson' => 'patterns/01-create-connect#Adapter, Decorator, Proxy, Facade',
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
            'lesson' => 'patterns/02-behaviour#Observer',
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
            'lesson' => 'patterns/02-behaviour#Chain of Responsibility и Pipeline',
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
            'lesson' => 'patterns/03-in-practice#Active Record или Data Mapper',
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
            'lesson' => 'patterns/01-create-connect#Фабрики: простая, Factory Method, Abstract Factory',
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
        [
            'level' => 'junior',
            'q' => 'На какие группы делят паттерны GoF? Назовите по два примера из жизни.',
            'source' => 'https://refactoring.guru/ru/design-patterns/catalog',
            'lesson' => 'patterns/01-create-connect#Зачем паттерны и какие они бывают',
            'a' => <<<'MD'
- **Порождающие** — как создавать объекты. Factory Method (`HasFactory` в Laravel), Builder (построитель запросов), Singleton.
- **Структурные** — как соединять. Adapter (обёртка над чужим SDK), Decorator (кеш поверх репозитория), Facade, Composite, Proxy.
- **Поведенческие** — как взаимодействуют. Strategy (способы доставки), Observer (события), Chain of Responsibility (middleware), Command (задача очереди), State, Template Method.

Перечислить все 23 не просят. Ценят рассказ: «вот здесь был `switch` на 200 строк, заменил на Strategy, новый способ доставки теперь добавляется одним классом».

Паттерн — это общее **название** решения. Начинают с проблемы, а не с желания применить паттерн.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем State отличается от Strategy?',
            'source' => 'https://refactoring.guru/ru/design-patterns/state',
            'lesson' => 'patterns/02-behaviour#State',
            'a' => <<<'MD'
По устройству почти одинаковы: объект передаёт работу другому объекту. Разница в смысле.

- **Strategy:** способ выбирают **снаружи**, стратегии друг о друге не знают. Доставка курьером или почтой.
- **State:** поведение зависит от **внутреннего состояния**, и состояние само знает, куда перейти. Черновик публикуют, опубликованное можно снять.

Признак для State: во многих методах повторяется `if ($this->status === ...)`.

Если отличаются только **разрешённые переходы**, хватит enum с методом `canMoveTo()`. Отдельные классы нужны, когда у каждого состояния своё поведение: свои проверки, цены, письма.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое паттерн Command? Где он есть в Laravel?',
            'source' => 'https://refactoring.guru/ru/design-patterns/command',
            'lesson' => 'patterns/02-behaviour#Command',
            'a' => <<<'MD'
Действие превращают в объект: что сделать и с какими данными. Раз это объект, его можно отложить, поставить в очередь, записать в журнал, повторить или отменить.

В Laravel это **задача очереди**: `SendInvoice::dispatch($order)`. Конструктор хранит данные, `handle()` выполняет.

Паттерн лежит и в основе шины команд: `CreateOrder` (данные) и `CreateOrderHandler` (действие). Так устроен Symfony Messenger.

**Команда или событие?**
- Команда — приказ: «создай счёт». Один получатель, может отказать.
- Событие — факт: «заказ оплачен». Получателей сколько угодно, в том числе ноль. Называют в прошедшем времени.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем отличаются Adapter и Facade? Зачем оборачивать чужой SDK?',
            'source' => 'https://refactoring.guru/ru/design-patterns/adapter',
            'lesson' => 'patterns/01-create-connect#Adapter, Decorator, Proxy, Facade',
            'a' => <<<'MD'
- **Adapter** подгоняет чужой интерфейс под **тот, который нужен нам**.
- **Facade** даёт простой вход в сложную подсистему. Интерфейс придумываем сами.

Фасады Laravel — это другое: статический доступ к объекту из контейнера.

**Зачем обёртка над SDK:**
1. Сменить поставщика можно в одном классе.
2. Ошибки чужого SDK превращаются в наши: `PaymentFailed` вместо `Stripe\Exception\CardException`.
3. В тестах подставляем простую реализацию.
4. Таймауты, логи и повторы — в одном месте.

Интерфейс пишут в терминах своего проекта. Если методы обёртки один в один повторяют SDK, менять поставщика она не поможет.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Builder и чем он отличается от Factory?',
            'source' => 'https://refactoring.guru/ru/design-patterns/builder',
            'lesson' => 'patterns/01-create-connect#Builder',
            'a' => <<<'MD'
- **Factory** выдаёт готовый объект за один вызов и решает, **какой** класс создать.
- **Builder** собирает сложный объект **по шагам**.

Самый знакомый Builder в PHP — построитель запросов: `where()`, `orderBy()`, `limit()`, а в конце `get()`. Ещё один — тестовые данные: `User::factory()->unverified()->count(3)->create()`.

Когда в PHP нужен свой: много необязательных частей и важен порядок или проверка перед сборкой.

Когда **не** нужен: параметров просто много. В PHP 8 есть именованные аргументы и значения по умолчанию: `new Report(from: $a, to: $b, currency: 'RUB')`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Composite? Приведите пример из бэкенда.',
            'source' => 'https://refactoring.guru/ru/design-patterns/composite',
            'lesson' => 'patterns/01-create-connect#Composite',
            'a' => <<<'MD'
Одиночный объект и группа отвечают на один интерфейс, поэтому код не различает их.

```php
interface Rule
{
    public function passes(int $value): bool;
}
final readonly class Min implements Rule
{
    public function __construct(private int $min) {}

    public function passes(int $value): bool
    {
        return $value >= $this->min;
    }
}
final readonly class All implements Rule
{
    /** @var list<Rule> */
    private array $rules;

    public function __construct(Rule ...$rules)
    {
        $this->rules = array_values($rules);
    }

    public function passes(int $value): bool
    {
        foreach ($this->rules as $rule) {
            if (! $rule->passes($value)) {
                return false;
            }
        }

        return true;
    }
}
$rule = new All(new Min(1), new All(new Min(5), new Min(10)));
var_dump($rule->passes(7), $rule->passes(12));
// → bool(false)
// → bool(true)
```

`All` внутри `All` работает без единой проверки типа. Встречается в меню, категориях, правах, условиях скидок, а также в отправке по нескольким каналам сразу.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Template Method? Чем заменить его, если не хочется наследования?',
            'source' => 'https://refactoring.guru/ru/design-patterns/template-method',
            'lesson' => 'patterns/02-behaviour#Template Method',
            'a' => <<<'MD'
Родитель задаёт порядок шагов, наследники заполняют отдельные шаги.

Пример: импорт всегда «открыть, проверить, разобрать, сохранить», а разбор у CSV и Excel разный. `import()` описан в абстрактном классе и объявлен `final`, `parse()` — `abstract protected`.

**Минусы:** наследник привязан к родителю, а родитель у класса в PHP один. Два независимых отличия (формат и место сохранения) дают взрыв классов: `CsvToDatabase`, `CsvToApi`, `ExcelToDatabase`…

**Замена — Strategy:** `Importer` получает в конструктор `Parser` и `Storage`. Порядок шагов остаётся в одном классе, части комбинируются свободно и тестируются отдельно.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое паттерн Specification?',
            'source' => 'https://martinfowler.com/apsupp/spec.pdf',
            'lesson' => 'patterns/02-behaviour#Specification',
            'a' => <<<'MD'
Бизнес-правило «подходит или нет» превращают в объект, который можно соединять с другими: «активный **и** (крупный **или** давний) клиент».

Нужен, когда одно правило используют в трёх местах: проверить объект в памяти, выбрать записи из базы, показать пользователю причину отказа.

**Трудность:** правило в PHP и условие в SQL — две записи одного и того же. Разойдутся — получите ошибку, которую сложно найти. Поэтому обе записи держат в одном классе и проверяют общим тестом.

В Laravel чаще хватает **scope** в модели: `Customer::active()->large()`. Specification оправдана, когда правил много, их комбинирует пользователь или они приходят из настроек.
MD,
        ],
        [
            'level' => 'senior',
            'q' => 'Когда паттерн вредит? Приведите пример, где вы бы его убрали.',
            'source' => 'https://refactoring.guru/ru/design-patterns/criticism',
            'lesson' => 'patterns/03-in-practice#Когда паттерн вредит',
            'a' => <<<'MD'
Паттерн вредит, когда решает проблему, которой нет.

- Интерфейс с **одной** реализацией «на будущее». Читателю нужен лишний прыжок, а будущее чаще оказывается другим. Исключение — граница с внешним миром: её подменяют в тестах.
- `Repository`, который просто повторяет методы Eloquent.
- Фабрика, внутри которой одна строка `new Order`.
- События вместо прямого вызова, когда получатель один и порядок важен: поток выполнения не проследить.
- Пять слоёв DTO, которые копируют одни и те же поля.

**Проверка:** «какое изменение станет дешевле?» Если ответа нет, пишите просто. Когда второй и третий случай появятся, форма абстракции станет видна сама.

Но упрощать стоит осознанно: прежде чем убрать слой, узнайте, зачем его добавили.
MD,
        ],
    ],
];
