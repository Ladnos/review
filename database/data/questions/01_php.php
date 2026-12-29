<?php

return [
    'slug' => 'php',
    'name' => 'PHP',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Чем отличаются == и === в PHP?',
            'source' => 'https://www.php.net/manual/en/types.comparisons.php',
            'lesson' => 'php/01-modern#Строгие типы',
            'a' => <<<'MD'
`==` сравнивает значения **с приведением типов**, `===` сравнивает значение **и тип** без приведения.

```php
0 == '0';      // true
0 == '';       // false (с PHP 8)
'1' == '01';   // true  (оба числовые строки)
null == false; // true
0 === '0';     // false
```

В PHP 8 сравнение числа с нечисловой строкой стало безопаснее: число приводится к строке, поэтому `0 == 'abc'` теперь `false` (раньше было `true`).

На практике почти всегда используют `===`, а в `in_array`/`array_search` передают третий аргумент `true` для строгого сравнения.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Какие типы данных есть в PHP?',
            'source' => 'https://www.php.net/manual/en/language.types.php',
            'lesson' => 'php/04-functions-memory#Какие типы есть в PHP',
            'a' => <<<'MD'
**Скалярные:** `bool`, `int`, `float`, `string`.
**Составные:** `array`, `object`, `callable`, `iterable`.
**Специальные:** `null`, `resource`.

Для type hints также есть: `mixed`, `void`, `never` (функция никогда не возвращает управление), `static`, `self`, nullable `?int`, union `int|string` (PHP 8.0), intersection `A&B` (8.1), DNF-типы `(A&B)|null` (8.2), `true`/`false` как отдельные типы (8.2).

`declare(strict_types=1);` в начале файла отключает неявное приведение скаляров при вызове функций из этого файла.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое strict_types и на что он влияет?',
            'source' => 'https://www.php.net/manual/en/language.types.declarations.php',
            'lesson' => 'php/01-modern#Строгие типы',
            'a' => <<<'MD'
`declare(strict_types=1);` включает строгий режим проверки скалярных типов **для вызовов, сделанных из этого файла**.

- Без него `function f(int $x)` при вызове `f('5')` молча приведёт строку к `5`.
- С ним будет `TypeError`.

Важно: режим определяется **файлом, где происходит вызов**, а не файлом, где объявлена функция. Возвращаемые значения проверяются по режиму файла, где объявлена функция. Исключение: `int` можно передать туда, где ожидается `float`.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Разница между include, require, include_once, require_once?',
            'source' => 'https://www.php.net/manual/en/function.require-once.php',
            'lesson' => 'php/02-runtime#Подключение файлов без Composer',
            'a' => <<<'MD'
- `include` — при отсутствии файла выдаёт **warning**, скрипт продолжает работу.
- `require` — при отсутствии файла **фатальная ошибка**, скрипт останавливается.
- `*_once` — подключает файл только один раз, повторные вызовы игнорируются (защита от повторного объявления функций/классов).

В современных проектах файлы классов почти не подключают руками: этим занимается автозагрузка Composer (PSR-4).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что нового появилось в PHP 8.x?',
            'source' => 'https://www.php.net/releases/8.6/index.php',
            'lesson' => 'php/04-functions-memory#Что добавили версии PHP 8',
            'a' => <<<'MD'
**8.0:** JIT, именованные аргументы, атрибуты `#[...]`, constructor property promotion, union types, `match`, nullsafe `?->`, `mixed`, `static` return type, `str_contains/str_starts_with`, `WeakMap`, исключения как выражения (`throw`).

**8.1:** enums, `readonly` свойства, `never`, fibers, intersection types, first-class callable `strlen(...)`, `new` в инициализаторах, `array_is_list`.

**8.2:** `readonly` классы, DNF-типы, `true/false/null` как типы, deprecated динамические свойства, `#[SensitiveParameter]`.

**8.3:** типизированные константы классов, `#[\Override]`, `json_validate()`, динамическое получение констант `C::{$name}`, глубокое клонирование readonly.

**8.4:** property hooks (`get`/`set` у свойств), асимметричная видимость `public private(set)`, `new Foo()->bar()` без скобок, `array_find/array_any/array_all`, атрибут `#[\Deprecated]`, lazy objects.

**8.5** (ноябрь 2025): оператор конвейера `|>` (`$title |> trim(...) |> strtolower(...)`), `clone($obj, ['prop' => $value])`, атрибут `#[\NoDiscard]`, `array_first()`/`array_last()`, встроенный URI-парсер.

**8.6** (ноябрь 2026): частичное применение функций (`str_replace(' ', '-', ?)` возвращает замыкание), `clamp()`, класс `Time\Duration`, enum `SortDirection`; сессионные cookie по умолчанию `HttpOnly` и `SameSite=Lax`.

На собеседовании важнее не перечислить всё, а рассказать про 3–5 возможностей, которыми вы пользовались: enum, `readonly`, `match`, promotion, property hooks.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое Composer и автозагрузка PSR-4?',
            'source' => 'https://getcomposer.org/doc/04-schema.md#psr-4',
            'lesson' => 'php/02-runtime#Composer',
            'a' => <<<'MD'
**Composer** — менеджер зависимостей PHP. `composer.json` описывает зависимости и их диапазоны версий, `composer.lock` фиксирует точные версии (его коммитят в репозиторий приложения).

- `composer install` — ставит ровно то, что в lock.
- `composer update` — обновляет пакеты в рамках ограничений и переписывает lock.
- `require-dev` — зависимости только для разработки (`--no-dev` на проде).

**PSR-4** — стандарт соответствия namespace и пути к файлу:

```json
"autoload": { "psr-4": { "App\\": "app/" } }
```

`App\Services\Payment` → `app/Services/Payment.php`. Composer регистрирует `spl_autoload_register`, который подключает файл при первом обращении к классу. На проде делают `composer dump-autoload -o`: PSR-4 превращается в готовую карту классов (classmap). Если класса в карте нет, Composer всё равно проверит файловую систему; полностью отключает эту проверку режим `--classmap-authoritative` (`-a`).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое PSR и какие стандарты важно знать?',
            'source' => 'https://www.php-fig.org/psr/',
            'lesson' => 'php/02-runtime#Стандарты PSR',
            'a' => <<<'MD'
PSR (PHP Standards Recommendations) — стандарты группы PHP-FIG для совместимости библиотек.

- **PSR-1, PSR-12 (и PER Coding Style)** — стиль кода.
- **PSR-3** — интерфейс логгера (`LoggerInterface`).
- **PSR-4** — автозагрузка.
- **PSR-6 / PSR-16** — кеш (полный и простой).
- **PSR-7** — HTTP-сообщения (иммутабельные Request/Response).
- **PSR-11** — контейнер (`ContainerInterface`: `get`, `has`).
- **PSR-14** — диспетчер событий.
- **PSR-15** — HTTP middleware и обработчики.
- **PSR-17 / PSR-18** — фабрики HTTP-сообщений и HTTP-клиент.

Laravel реализует PSR-3, PSR-11, PSR-16, и умеет работать с PSR-7 через мост.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают замыкания (Closure) и стрелочные функции в PHP?',
            'source' => 'https://www.php.net/manual/en/functions.anonymous.php',
            'lesson' => 'php/04-functions-memory#Замыкания и стрелочные функции',
            'a' => <<<'MD'
Анонимная функция — объект класса `Closure`. Внешние переменные захватываются **явно** через `use`, по значению (по ссылке — `use (&$x)`):

```php
$rate = 2;
$f = function (int $x) use ($rate) { return $x * $rate; };
```

Стрелочные функции (PHP 7.4) захватывают внешние переменные **автоматически по значению** и состоят из одного выражения:

```php
$f = fn (int $x) => $x * $rate;
```

Внутри замыкания в классе доступен `$this` (если не `static function`). `Closure::bind`/`bindTo`/`call` позволяют сменить контекст `$this` и область видимости. First-class callable: `$f = strlen(...);`, `$m = $obj->method(...);`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое генераторы (yield) и зачем они нужны?',
            'source' => 'https://www.php.net/manual/en/language.generators.overview.php',
            'lesson' => 'php/04-functions-memory#Генераторы',
            'a' => <<<'MD'
Генератор — функция с `yield`, которая возвращает объект `Generator` и отдаёт значения **по одному, лениво**, сохраняя своё состояние между итерациями.

```php
function readLines(string $path): Generator {
    $h = fopen($path, 'r');
    while (($line = fgets($h)) !== false) {
        yield $line;
    }
    fclose($h);
}
foreach (readLines('big.csv') as $line) { /* ... */ }
```

Плюс — экономия памяти: не нужно грузить весь файл или выборку в массив. Есть `yield $key => $value`, `yield from` (делегирование), `send()` для передачи значений внутрь.

В Laravel на генераторах построены `LazyCollection`, `cursor()` и `lazy()` у Eloquent.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как PHP управляет памятью? Что такое сборщик мусора?',
            'source' => 'https://www.php.net/manual/en/features.gc.php',
            'lesson' => 'php/04-functions-memory#Как PHP освобождает память',
            'a' => <<<'MD'
Основной механизм — **подсчёт ссылок** (refcount). У каждого значения (zval) есть счётчик; когда он падает до нуля, память освобождается сразу.

Проблема — **циклические ссылки** (`$a->b = $b; $b->a = $a;`): счётчики никогда не обнулятся. Для них есть **сборщик циклов** (GC), который периодически (при заполнении буфера возможных корней, ~10 000) ищет недостижимые циклы. Можно вызвать вручную `gc_collect_cycles()`.

Для массивов и строк действует **copy-on-write**: копия создаётся только при изменении.

В классической модели PHP-FPM вся память запроса освобождается в конце запроса, поэтому утечки заметны в основном в долгоживущих процессах: воркеры очередей, Octane, демоны. Для них важны `WeakMap`, `unset`, ограничение `--max-jobs`/`--memory` у воркера.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как обрабатываются ошибки и исключения в PHP? Чем Error отличается от Exception?',
            'source' => 'https://www.php.net/manual/en/language.errors.php7.php',
            'lesson' => 'php/01-modern#Ошибки',
            'a' => <<<'MD'
Иерархия начинается с интерфейса `Throwable`, от него две ветки:

- `Exception` — ошибки уровня приложения (`InvalidArgumentException`, `RuntimeException`, `PDOException`...).
- `Error` — внутренние ошибки движка (`TypeError`, `ValueError`, `ArgumentCountError`, `DivisionByZeroError`, вызов несуществующего метода).

`catch (Exception $e)` **не поймает** `Error`, для всего ловят `Throwable`.

```php
try {
    $service->pay($order);
} catch (PaymentDeclined $e) {
    // ожидаемая бизнес-ситуация
} finally {
    // выполнится всегда
}
```

Старые ошибки (warning, notice) перехватываются через `set_error_handler`; Laravel превращает их в `ErrorException`. Хорошая практика — свои доменные исключения и единая обработка в одном месте (в Laravel — `withExceptions` в `bootstrap/app.php`).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое enum в PHP 8.1 и чем backed enum отличается от pure?',
            'source' => 'https://www.php.net/manual/en/language.enumerations.php',
            'lesson' => 'php/01-modern#Что использовать каждый день',
            'a' => <<<'MD'
Enum — тип с фиксированным набором значений.

```php
enum Status: string {   // backed enum
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string {
        return match ($this) {
            self::Draft => 'Черновик',
            self::Published => 'Опубликован',
        };
    }
}

Status::from('draft');      // Status::Draft или ValueError
Status::tryFrom('x');       // null
Status::cases();            // все варианты
```

**Pure enum** (`enum Suit { case Hearts; }`) не имеет скалярного значения. **Backed** имеет `int` или `string`, его удобно хранить в БД. Enum могут иметь методы, константы, реализовывать интерфейсы, но не могут иметь состояние. В Laravel enum можно указать в `casts()` модели и использовать в правилах валидации `Rule::enum(Status::class)`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое readonly свойства и классы?',
            'source' => 'https://www.php.net/manual/en/language.oop5.properties.php',
            'lesson' => 'php/01-modern#Что использовать каждый день',
            'a' => <<<'MD'
`readonly` свойство можно инициализировать **один раз и только изнутри класса** (с 8.4 запись доступна и классам-наследникам: `readonly` по умолчанию означает `protected(set)`). Повторная запись — `Error`. Свойство обязательно типизировано.

```php
final class Money {
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {}

    public function add(Money $o): self {
        return new self($this->amount + $o->amount, $this->currency);
    }
}
```

`readonly class` (8.2) делает readonly все свойства. Это удобно для **Value Object** и DTO. Нюанс: readonly защищает ссылку, а не содержимое объекта внутри свойства. Клонирование с изменением: с 8.5 — `clone($this, ['amount' => 5])`, с 8.3 — переинициализация внутри `__clone`, раньше — новый объект через `new`.
MD,
        ],
        [
            'level' => 'senior',
            'q' => 'Как работает PHP-FPM и OPcache? Что такое JIT?',
            'source' => 'https://www.php.net/manual/en/install.fpm.php',
            'lesson' => 'php/02-runtime#OPcache',
            'a' => <<<'MD'
**PHP-FPM** — менеджер процессов FastCGI. Веб-сервер (nginx) передаёт запрос по FastCGI, FPM отдаёт его свободному воркеру из пула. Режимы пула: `static`, `dynamic` (`pm.max_children`, `pm.start_servers`, `pm.min/max_spare_servers`), `ondemand`. `pm.max_requests` перезапускает воркер после N запросов (защита от утечек). Каждый запрос начинается «с чистого листа» (shared-nothing).

**OPcache** кеширует скомпилированный байткод (opcodes) в общей памяти, чтобы не парсить файлы на каждый запрос. На проде `opcache.validate_timestamps=0` и сброс кеша при деплое. Есть **preloading** — загрузка классов в память при старте FPM.

**JIT** (PHP 8) компилирует горячий байткод в машинный код. Даёт большой выигрыш для CPU-задач (математика, обработка изображений), но мало для типичного веб-приложения, где время уходит на I/O (БД, сеть).

Альтернатива модели FPM — долгоживущие серверы: **Laravel Octane** на Swoole/RoadRunner/FrankenPHP: приложение загружается один раз и обслуживает много запросов.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое трейты и какие у них проблемы?',
            'source' => 'https://www.php.net/manual/en/language.oop5.traits.php',
            'lesson' => 'php/05-class-mechanics#Трейты',
            'a' => <<<'MD'
Трейт — механизм горизонтального переиспользования кода: методы и свойства «копируются» в класс при компиляции.

```php
trait HasSlug {
    public function slug(): string { return Str::slug($this->title); }
}
class Post { use HasSlug; }
```

Конфликты имён решаются через `insteadof` и `as`. Трейт может иметь абстрактные и статические методы, свойства, константы (8.2).

**Минусы:** скрытые зависимости (трейт ожидает, что у класса есть `$this->title`), неочевидность, сложнее тестировать отдельно, легко превратить в «мусорный ящик». Трейт — не тип: нельзя сделать `instanceof HasSlug`. Предпочтительнее композиция, но для небольших переиспользуемых кусков (как `HasFactory`, `SoftDeletes` в Laravel) трейты уместны.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое магические методы? Назовите основные.',
            'source' => 'https://www.php.net/manual/en/language.oop5.magic.php',
            'lesson' => 'php/05-class-mechanics#Магические методы',
            'a' => <<<'MD'
Методы, которые PHP вызывает автоматически в определённых ситуациях:

- `__construct`, `__destruct` — создание и уничтожение объекта.
- `__get`, `__set`, `__isset`, `__unset` — обращение к недоступным свойствам.
- `__call`, `__callStatic` — вызов недоступных методов.
- `__toString` — приведение к строке.
- `__invoke` — вызов объекта как функции.
- `__clone` — после клонирования (для глубокого копирования).
- `__serialize` / `__unserialize` — сериализация (старая пара `__sleep` / `__wakeup` с PHP 8.5 считается устаревшей).
- `__set_state`, `__debugInfo`.

Laravel активно использует магию: атрибуты Eloquent через `__get/__set`, фасады через `__callStatic`, scopes и динамические `where*` через `__call`.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Чем static отличается от self? Что такое позднее статическое связывание?',
            'source' => 'https://www.php.net/manual/en/language.oop5.late-static-bindings.php',
            'lesson' => 'php/05-class-mechanics#self, static и parent',
            'a' => <<<'MD'
`self` указывает на класс, **в котором написан код**. `static` — на класс, **у которого фактически вызван метод** (позднее статическое связывание, LSB).

```php
class Model {
    public static function create(): static { return new static(); }
    public static function createSelf(): self { return new self(); }
}
class User extends Model {}

User::create();     // User
User::createSelf(); // Model
```

Eloquent построен на LSB: `User::query()`, `User::find()` создают именно `User`. `parent::` обращается к реализации родителя.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как сделать несколько HTTP-запросов параллельно в PHP и Laravel?',
            'source' => 'https://laravel.com/docs/13.x/http-client#concurrent-requests',
            'lesson' => 'php/02-runtime#Несколько запросов сразу',
            'origin' => ['По мотивам твоего прошлого собеса', ''],
            'a' => <<<'MD'
Последовательные запросы складывают задержки: 2 с + 3 с = 5 с. Параллельно — столько, сколько самый медленный.

```php
$responses = Http::pool(fn (Pool $pool) => [
    $pool->as('rating')->timeout(2)->get($ratingUrl),
    $pool->as('risk')->timeout(2)->get($riskUrl),
]);

$rating = $this->jsonOrNull($responses['rating'], 'rating');

private function jsonOrNull(mixed $response, string $service): ?array
{
    if ($response instanceof Response && $response->successful()) {
        return $response->json();
    }
    Log::warning('Внешний сервис недоступен', ['service' => $service]);

    return null;
}
```

**Главный подвох:** при таймауте `pool` не бросает исключение, а кладёт в массив **объект** `ConnectionException`. Вызов `$responses['rating']->json()` упадёт, поэтому тип результата нужно проверить.

Под капотом — Guzzle и `curl_multi`: один процесс PHP ждёт несколько сокетов сразу. Потоков здесь нет. Для других задач есть `Concurrency::run()` (отдельные процессы) и очереди.
MD,
        ],
    ],
];
