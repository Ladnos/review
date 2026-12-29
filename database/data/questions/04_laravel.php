<?php

return [
    'slug' => 'laravel',
    'name' => 'Laravel',
    'questions' => [
        [
            'level' => 'middle',
            'q' => 'Опишите жизненный цикл запроса в Laravel.',
            'source' => 'https://laravel.com/docs/13.x/lifecycle',
            'lesson' => 'laravel/01-request#От запроса до ответа',
            'a' => <<<'MD'
1. Веб-сервер направляет запрос в `public/index.php`.
2. Подключается автозагрузка Composer, создаётся приложение из `bootstrap/app.php` (контейнер).
3. Запрос передаётся **HTTP Kernel**, который выполняет bootstrappers: загрузка `.env` и конфигов, обработка ошибок, регистрация фасадов, **регистрация и загрузка сервис-провайдеров** (сначала `register()` у всех, потом `boot()`).
4. Запрос проходит **глобальные middleware** (обрезка строк, CORS, maintenance...).
5. **Router** находит маршрут, применяет middleware группы и маршрута (`web`: сессии, CSRF, cookies; `api`; `auth`...).
6. Выполняется контроллер/замыкание, зависимости резолвятся контейнером, срабатывает Form Request и route model binding.
7. Результат превращается в `Response` и возвращается через middleware в обратном порядке.
8. Ответ отправляется клиенту, затем вызывается `terminate()` у kernel и terminable middleware.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Service Container? Чем bind отличается от singleton и scoped?',
            'source' => 'https://laravel.com/docs/13.x/container',
            'lesson' => 'laravel/01-request#Контейнер',
            'a' => <<<'MD'
Service Container — IoC-контейнер Laravel: хранит правила создания объектов и автоматически внедряет зависимости (autowiring через Reflection по type hints).

```php
$this->app->bind(PaymentGateway::class, StripeGateway::class);
$this->app->singleton(RatesClient::class, fn ($app) => new RatesClient(config('rates.key')));
$this->app->scoped(CurrentTenant::class);
```

- `bind` — **новый экземпляр** при каждом резолве.
- `singleton` — **один экземпляр** на всё время жизни приложения (в Octane — между запросами!).
- `scoped` — один экземпляр **в рамках запроса/джобы**, сбрасывается между ними. Важно для Octane и воркеров очередей.
- `instance` — зарегистрировать уже готовый объект.

Также: контекстное связывание `$this->app->when(A::class)->needs(Iface::class)->give(Impl::class)`, теги, `extend` для декорирования, атрибуты `#[Bind]`, `#[Singleton]`, `#[Config('app.name')]` в новых версиях.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Service Provider? Чем register() отличается от boot()?',
            'source' => 'https://laravel.com/docs/13.x/providers',
            'lesson' => 'laravel/01-request#Service provider: register и boot',
            'a' => <<<'MD'
Service Provider — центральное место настройки приложения: регистрация привязок в контейнере, событий, маршрутов, макросов, политик и т.д. Список провайдеров — в `bootstrap/providers.php`.

- `register()` — **только** регистрирует привязки в контейнере. Здесь нельзя использовать другие сервисы, потому что они могут быть ещё не зарегистрированы.
- `boot()` — вызывается **после** `register()` всех провайдеров. Здесь можно использовать любые сервисы: настраивать `Gate`, `Model::preventLazyLoading()`, `RateLimiter::for(...)`, view composers.

**Deferred providers** (`implements DeferrableProvider` + метод `provides()`) загружаются только когда реально нужен их сервис, что ускоряет загрузку.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают фасады? Чем фасад отличается от хелпера и DI?',
            'source' => 'https://laravel.com/docs/13.x/facades',
            'lesson' => 'laravel/01-request#Контейнер',
            'a' => <<<'MD'
Фасад — класс со статическим интерфейсом к объекту из контейнера. `Cache::get('key')`:
1. срабатывает `__callStatic` базового `Facade`;
2. `getFacadeAccessor()` возвращает ключ (`'cache'`);
3. объект достаётся из контейнера (и кешируется);
4. на нём вызывается метод.

Это **не статические классы** в привычном смысле, поэтому их можно мокать: `Cache::shouldReceive('get')->andReturn(...)`, `Mail::fake()`.

Хелперы (`cache()`, `app()`) делают то же самое. DI через конструктор делает зависимости явными. Фасады удобны в контроллерах и простых местах; в доменных сервисах лучше DI, чтобы класс не разрастался скрытыми зависимостями. Real-time facades: `use Facades\App\Services\Rates;`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое middleware и как их зарегистрировать в Laravel 11+?',
            'source' => 'https://laravel.com/docs/13.x/middleware',
            'lesson' => 'laravel/01-request#Middleware',
            'a' => <<<'MD'
Middleware — фильтр, через который проходит HTTP-запрос до контроллера и ответ после. Используются для аутентификации, CSRF, CORS, rate limiting, локализации, логирования.

В Laravel 11+ нет `Http/Kernel.php`, настройка в `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->append(LogRequests::class);           // глобальный
    $middleware->web(append: [SetLocale::class]);      // в группу web
    $middleware->alias(['admin' => EnsureAdmin::class]);
})
```

На маршруте: `Route::get(...)->middleware(['auth', 'admin'])`. Параметры: `->middleware('role:editor')` → `handle($request, $next, string $role)`. Terminable middleware реализует `terminate($request, $response)`, который выполняется после отправки ответа.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое миграции и сидеры? Как откатить миграцию?',
            'source' => 'https://laravel.com/docs/13.x/migrations',
            'lesson' => 'laravel/06-everyday#Миграции и сидеры',
            'a' => <<<'MD'
**Миграции** — версионирование схемы БД кодом. Каждая миграция имеет `up()` и `down()`. Laravel хранит выполненные миграции в таблице `migrations` с номером batch.

- `php artisan migrate` — выполнить новые.
- `migrate:rollback` — откатить последний batch (`--step=N`).
- `migrate:fresh` — удалить все таблицы и накатить заново (`--seed`).
- `migrate:status` — статус.
- `schema:dump` — схлопнуть старые миграции в SQL-дамп.

**Сидеры** наполняют БД данными (`db:seed`), обычно вместе с **фабриками** (`User::factory()->count(10)->create()`).

Правила: не редактировать уже выполненные на проде миграции, а создавать новые; учитывать блокировки таблиц при изменениях больших таблиц.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое проблема N+1 и как её решать в Eloquent?',
            'source' => 'https://laravel.com/docs/13.x/eloquent-relationships#eager-loading',
            'lesson' => 'laravel/02-eloquent#N+1',
            'a' => <<<'MD'
N+1 — когда получаем N записей одним запросом, а затем для каждой делаем ещё по запросу за связью:

```php
$posts = Post::all();            // 1 запрос
foreach ($posts as $post) {
    echo $post->author->name;     // + N запросов
}
```

Решение — **eager loading**:

```php
Post::with('author')->get();                      // 2 запроса
Post::with(['comments' => fn ($q) => $q->latest()])->get();
$posts->load('tags');                             // догрузить у коллекции
$posts->loadMissing('author');
Post::withCount('comments')->get();               // comments_count без загрузки
```

Обнаружение: `Model::preventLazyLoading(! app()->isProduction())` в `AppServiceProvider::boot()` бросит исключение при ленивой загрузке; Laravel Debugbar/Telescope покажут количество запросов. Также есть `Model::automaticallyEagerLoadRelationships()` (Laravel 12+).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Какие виды связей есть в Eloquent?',
            'source' => 'https://laravel.com/docs/13.x/eloquent-relationships',
            'lesson' => 'laravel/06-everyday#Связи Eloquent',
            'a' => <<<'MD'
- `hasOne` / `belongsTo` — один к одному (у `belongsTo` внешний ключ в текущей таблице).
- `hasMany` / `belongsTo` — один ко многим.
- `belongsToMany` — многие ко многим через pivot-таблицу (`withPivot`, `withTimestamps`, `using(CustomPivot::class)`, `attach/detach/sync/toggle`).
- `hasOneThrough` / `hasManyThrough` — через промежуточную модель (страна → пользователи → посты).
- **Полиморфные:** `morphOne`, `morphMany`, `morphTo` (комментарии к постам и видео: `commentable_type`, `commentable_id`), `morphToMany` / `morphedByMany` (теги).
- `hasOne(...)->latestOfMany()` / `ofMany(...)` — одна запись из многих (последний заказ).

Для полиморфных связей рекомендуется `Relation::enforceMorphMap([...])`, чтобы в БД хранились короткие алиасы, а не имена классов.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое $fillable и $guarded? Что такое Mass Assignment?',
            'source' => 'https://laravel.com/docs/13.x/eloquent#mass-assignment',
            'lesson' => 'laravel/02-eloquent#Массовое присваивание',
            'a' => <<<'MD'
**Mass assignment** — заполнение модели массивом: `User::create($request->all())`. Уязвимость: пользователь может передать лишнее поле, например `is_admin=1`.

- `$fillable` — белый список полей, которые можно заполнять массово.
- `$guarded` — чёрный список; `$guarded = []` разрешает всё (опасно с `$request->all()`).

При попытке заполнить защищённое поле оно молча игнорируется (или бросается исключение при `Model::preventSilentlyDiscardingAttributes()`).

Лучшая практика: передавать только провалидированные данные — `User::create($request->validated())`, и всё равно держать `$fillable`. В новых версиях можно использовать атрибут `#[Fillable([...])]`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Accessors, Mutators и Casts?',
            'source' => 'https://laravel.com/docs/13.x/eloquent-mutators',
            'lesson' => 'laravel/06-everyday#Accessors, mutators и casts',
            'a' => <<<'MD'
**Accessor/Mutator** — преобразование атрибута при чтении/записи. Современный синтаксис:

```php
protected function name(): Attribute {
    return Attribute::make(
        get: fn (string $v) => ucfirst($v),
        set: fn (string $v) => strtolower($v),
    );
}
```

**Casts** — автоматическое приведение типов:

```php
protected function casts(): array {
    return [
        'is_active' => 'boolean',
        'settings' => 'array',            // JSON <-> array
        'options' => AsCollection::class,
        'published_at' => 'datetime',
        'status' => OrderStatus::class,   // enum
        'price' => MoneyCast::class,      // свой cast
        'secret' => 'encrypted',
        'password' => 'hashed',
    ];
}
```

Свой cast реализует `CastsAttributes` с методами `get` и `set`, удобен для Value Object.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Query Scopes? Глобальные и локальные.',
            'source' => 'https://laravel.com/docs/13.x/eloquent#query-scopes',
            'lesson' => 'laravel/06-everyday#Scopes',
            'a' => <<<'MD'
**Локальный scope** — переиспользуемое условие запроса:

```php
#[Scope]
protected function active(Builder $q): void { $q->where('is_active', true); }
// или старый синтаксис: public function scopeActive(Builder $q)

User::active()->get();
```

**Глобальный scope** применяется ко всем запросам модели автоматически. Пример встроенного — `SoftDeletes` (добавляет `whereNull('deleted_at')`). Свой:

```php
#[ScopedBy(TenantScope::class)]
class Order extends Model {}
```

Отключение: `Order::withoutGlobalScope(TenantScope::class)`, `withTrashed()`. Глобальные scopes удобны для мультитенантности, но опасны неочевидностью: про них легко забыть при отладке.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое Soft Deletes?',
            'source' => 'https://laravel.com/docs/13.x/eloquent#soft-deleting',
            'lesson' => 'laravel/06-everyday#Soft Deletes',
            'a' => <<<'MD'
Мягкое удаление: вместо `DELETE` запись помечается датой в колонке `deleted_at`.

```php
use SoftDeletes;   // в модели
$table->softDeletes(); // в миграции
```

- `$post->delete()` — ставит `deleted_at`.
- `Post::withTrashed()`, `Post::onlyTrashed()` — включить удалённые.
- `$post->restore()`, `$post->forceDelete()` — восстановить / удалить окончательно.
- `$post->trashed()` — проверка.

Нюансы: уникальный индекс (например, по `email`) мешает создать запись заново. Правильно в PostgreSQL — частичный индекс `CREATE UNIQUE INDEX ... ON users (email) WHERE deleted_at IS NULL`. **Ловушка:** составной `UNIQUE (email, deleted_at)` не помогает: у живых записей `deleted_at = NULL`, а `NULL` не равен `NULL`, поэтому дубли активных пользователей пройдут. В MySQL используют вычисляемую колонку, которая равна 1 у живых записей и `NULL` у удалённых, и уникальный индекс по `(email, эта_колонка)`; связанные записи не удаляются автоматически; таблицы растут, поэтому есть `Prunable`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает валидация в Laravel? Что такое Form Request?',
            'source' => 'https://laravel.com/docs/13.x/validation',
            'lesson' => 'laravel/04-api#Проверка данных',
            'a' => <<<'MD'
Простая валидация в контроллере:

```php
$data = $request->validate([
    'email' => ['required', 'email', Rule::unique('users')->ignore($user)],
    'age' => 'nullable|integer|min:18',
    'items' => 'array|min:1',
    'items.*.qty' => 'required|integer|min:1',
]);
```

**Form Request** — отдельный класс (`php artisan make:request StoreOrderRequest`):
- `authorize()` — может ли пользователь выполнить действие;
- `rules()` — правила;
- `messages()`, `attributes()`, `prepareForValidation()`, `after()`.

Внедряется в метод контроллера; если валидация не прошла — редирект с ошибками (web) или JSON 422 (API). Контроллер получает уже проверенные данные через `$request->validated()` или `$request->safe()->only([...])`.

Свои правила: класс `implements ValidationRule` с методом `validate($attribute, $value, $fail)`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают очереди (Queues) в Laravel?',
            'source' => 'https://laravel.com/docs/13.x/queues',
            'lesson' => 'laravel/03-queues-tests#Очередь',
            'a' => <<<'MD'
Очереди выносят долгие задачи (письма, обработка файлов, запросы к API) из HTTP-запроса в фоновые воркеры.

```php
class ProcessPodcast implements ShouldQueue {
    use Queueable;
    public $tries = 3;
    public $backoff = [10, 60, 300];
    public function __construct(public Podcast $podcast) {}
    public function handle(AudioProcessor $p): void { /* ... */ }
    public function failed(Throwable $e): void { /* ... */ }
}
ProcessPodcast::dispatch($podcast)->onQueue('media')->delay(now()->addMinute());
```

- **Драйверы:** database, redis, sqs, beanstalkd, sync.
- **Воркер:** `php artisan queue:work --queue=high,default --tries=3`; держится через Supervisor; после деплоя — `queue:restart` (воркер держит код в памяти).
- **Horizon** — дашборд и управление воркерами для Redis.
- Модели сериализуются как идентификатор (`SerializesModels`) и перезагружаются из БД при выполнении.
- **Failed jobs** — таблица `failed_jobs`, `queue:retry`.
- **Batches** (`Bus::batch`), **chains** (`Bus::chain`), **unique jobs** (`ShouldBeUnique`), middleware джоб (`WithoutOverlapping`, `RateLimited`).
- Диспатч внутри транзакции: `->afterCommit()`, иначе джоба может стартовать до коммита и не найти запись.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают события и слушатели? Когда использовать их вместо прямого вызова?',
            'source' => 'https://laravel.com/docs/13.x/events',
            'lesson' => 'laravel/06-everyday#События и слушатели',
            'a' => <<<'MD'
Событие — объект с данными о случившемся (`OrderShipped`). Слушатели реагируют на него. В Laravel 11+ слушатели обнаруживаются автоматически по type hint метода `handle(OrderShipped $event)`.

```php
OrderShipped::dispatch($order);

class SendShipmentNotification implements ShouldQueue {
    public function handle(OrderShipped $event): void { /* ... */ }
}
```

**Когда использовать:** побочные эффекты, не являющиеся частью основной операции (уведомить, обновить статистику, сбросить кеш), и нужно развязать модули: модуль заказов не должен знать про модуль аналитики.

**Когда не надо:** если без действия операция некорректна (списать деньги при оформлении заказа). Тогда это явный вызов в сервисе, иначе логика становится неочевидной.

Есть **subscribers** (несколько событий в одном классе) и `Event::fake()` в тестах.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Gates и Policies?',
            'source' => 'https://laravel.com/docs/13.x/authorization',
            'lesson' => 'laravel/01-request#Права',
            'a' => <<<'MD'
Механизмы **авторизации** (что пользователь может делать, в отличие от аутентификации — кто он).

**Gate** — замыкание для действия, не привязанного к модели:

```php
Gate::define('view-admin', fn (User $u) => $u->is_admin);
Gate::allows('view-admin');
```

**Policy** — класс с правилами для модели (`PostPolicy::update(User $user, Post $post)`). Обнаруживается автоматически по имени.

Использование:
- `Gate::authorize('update', $post)` в контроллере. Привычный `$this->authorize(...)` в Laravel 11+ работает, только если добавить в базовый контроллер трейт `AuthorizesRequests`;
- `->can('update', 'post')` middleware на маршруте;
- `@can('update', $post)` в Blade;
- `$user->can('update', $post)`.

`before()` в policy позволяет дать суперадмину всё. Ответ с сообщением: `Response::deny('...')`, `denyAsNotFound()`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем Sanctum отличается от Passport?',
            'source' => 'https://laravel.com/docs/13.x/sanctum',
            'lesson' => 'laravel/04-api#Вход: Sanctum или Passport',
            'a' => <<<'MD'
**Sanctum** — лёгкая аутентификация:
- **SPA-аутентификация** через cookie-сессию (для своего фронтенда на том же домене/поддомене), с CSRF-защитой;
- **API-токены** (personal access tokens) с abilities, хранятся хешем в таблице `personal_access_tokens`;
- подходит для мобильных приложений и собственного SPA.

**Passport** — полноценный **OAuth2-сервер** (на базе league/oauth2-server): authorization code + PKCE, client credentials, refresh tokens. Нужен, когда **сторонние приложения** получают доступ к API от имени пользователей («Войти через наш сервис»).

Правило: если не нужен OAuth2 для третьих сторон — Sanctum.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает кеширование в Laravel?',
            'source' => 'https://laravel.com/docs/13.x/cache',
            'lesson' => 'laravel/05-performance#Кеш',
            'a' => <<<'MD'
```php
Cache::put('key', $value, now()->addMinutes(10));
Cache::get('key', 'default');
Cache::remember('users:top', 600, fn () => User::top()->get());
Cache::forever('settings', $s);
Cache::forget('key');
Cache::flexible('stats', [5, 10], fn () => ...); // stale-while-revalidate
Cache::lock('import', 120)->get(fn () => ...);   // атомарная блокировка
```

Драйверы: file, database, redis, memcached, array, dynamodb. **Теги** (`Cache::tags(['posts'])->flush()`) работают в redis и memcached (и в `array` для тестов); драйверы `file`, `database`, `dynamodb` и `storage` их не поддерживают.

Кеш приложения при деплое: `php artisan optimize` (= `config:cache`, `route:cache`, `view:cache`, `event:cache`). После `config:cache` файл `.env` больше не загружается, поэтому `env()` вне конфигов увидит только настоящие переменные окружения системы, а для значений из `.env` вернёт `null`. Поэтому `env()` вызывают только в `config/*.php`.

Проблемы кеширования: инвалидация, **cache stampede** (решается блокировками, `flexible`, прогревом), консистентность.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают транзакции в Laravel?',
            'source' => 'https://laravel.com/docs/13.x/database#database-transactions',
            'lesson' => 'laravel/02-eloquent#Транзакции',
            'a' => <<<'MD'
```php
DB::transaction(function () use ($order) {
    $order->update(['status' => 'paid']);
    $order->user->decrement('balance', $order->total);
}, attempts: 3); // повтор при deadlock
```

При исключении — автоматический rollback. Ручное управление: `DB::beginTransaction()`, `DB::commit()`, `DB::rollBack()`. Вложенные транзакции реализуются через **savepoints**.

Блокировки строк:
- `->lockForUpdate()` — `SELECT ... FOR UPDATE`, другие не могут читать с блокировкой и писать;
- `->sharedLock()` — разделяемая блокировка: `FOR SHARE` в PostgreSQL, `LOCK IN SHARE MODE` в MySQL; другие могут читать, но не изменять.

Важно: внешние побочные эффекты (письма, джобы, HTTP) не откатываются — их выполняют после коммита: `DB::afterCommit()`, `dispatch()->afterCommit()`, `ShouldQueueAfterCommit`.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое Route Model Binding?',
            'source' => 'https://laravel.com/docs/13.x/routing#route-model-binding',
            'lesson' => 'laravel/04-api#Привязка моделей к маршруту',
            'a' => <<<'MD'
Автоматическая подстановка модели по параметру маршрута.

```php
Route::get('/posts/{post}', fn (Post $post) => $post);           // по id
Route::get('/posts/{post:slug}', fn (Post $post) => $post);      // по slug
```

Если не найдено — 404. Варианты:
- `getRouteKeyName()` в модели — поле по умолчанию;
- **scoped binding**: `/users/{user}/posts/{post:slug}` ищет пост только среди постов пользователя (`->scopeBindings()`);
- `->withTrashed()` — включать мягко удалённые;
- явное связывание `Route::bind('post', fn ($v) => ...)` в провайдере;
- enum в параметре маршрута тоже резолвится автоматически.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое API Resources?',
            'source' => 'https://laravel.com/docs/13.x/eloquent-resources',
            'lesson' => 'laravel/04-api#Ответ через Resource',
            'a' => <<<'MD'
Слой трансформации моделей в JSON. Отделяет структуру API от структуры БД.

```php
class UserResource extends JsonResource {
    public function toArray(Request $request): array {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when($request->user()?->isAdmin(), $this->email),
            'posts' => PostResource::collection($this->whenLoaded('posts')),
            'posts_count' => $this->whenCounted('posts'),
        ];
    }
}
return UserResource::collection(User::paginate());
```

`whenLoaded` предотвращает N+1: связь выводится, только если была загружена через `with`. Пагинация автоматически добавляет `links` и `meta`. Метаданные — через `additional()` или `with()`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Task Scheduling?',
            'source' => 'https://laravel.com/docs/13.x/scheduling',
            'lesson' => 'laravel/06-everyday#Расписание',
            'a' => <<<'MD'
Планировщик позволяет описывать cron-задачи кодом (в `routes/console.php` или `bootstrap/app.php`), а в crontab сервера нужна одна строка:

```
* * * * * cd /app && php artisan schedule:run >> /dev/null 2>&1
```

```php
Schedule::command('reports:daily')->dailyAt('03:00')->timezone('Europe/Moscow');
Schedule::job(new PruneOldLogs)->hourly()->withoutOverlapping();
Schedule::call(fn () => ...)->name('sync-rates')->everyFiveMinutes()->onOneServer();
```

Важные опции: `withoutOverlapping()` (не запускать, если предыдущий ещё идёт), `onOneServer()` (при нескольких серверах; нужен общий кеш: database, memcached, dynamodb или redis). Для замыканий обе опции требуют имени через `->name(...)`, иначе будет исключение. Ещё есть `runInBackground()`, `evenInMaintenanceMode()`, хуки `onSuccess/onFailure`. Локально — `php artisan schedule:work`.
MD,
        ],
        [
            'level' => 'senior',
            'q' => 'Что такое Laravel Octane и какие у него подводные камни?',
            'source' => 'https://laravel.com/docs/13.x/octane',
            'lesson' => 'laravel/05-performance#Octane и состояние между запросами',
            'a' => <<<'MD'
Octane запускает приложение на долгоживущих серверах (**FrankenPHP, Swoole, RoadRunner**): фреймворк загружается **один раз**, потом обслуживает тысячи запросов. Это убирает накладные расходы на бутстрап и сильно поднимает RPS.

Подводные камни — **состояние живёт между запросами**:
- синглтоны, в которые внедрён `Request`, конфиг или текущий пользователь, будут хранить **данные первого запроса**. Нужно внедрять резолверы (замыкания) или использовать `scoped`;
- статические свойства и массивы накапливают данные — утечки памяти;
- изменения кода требуют перезапуска (`octane:reload`, `--watch` локально);
- соединения с БД и Redis переиспользуются.

Плюсы Swoole: конкурентные задачи (`Octane::concurrently`), Octane cache, тики.
MD,
        ],
        [
            'level' => 'senior',
            'q' => 'Как организовать бизнес-логику в большом Laravel-приложении?',
            'source' => 'https://laravel.com/docs/13.x/structure',
            'lesson' => 'laravel/01-request#Тонкий контроллер',
            'a' => <<<'MD'
Контроллеры и модели должны оставаться тонкими. Распространённые подходы:

- **Actions** — класс на одно действие: `CreateOrder::handle(...)`. Переиспользуется из контроллера, джобы, команды.
- **Service-слой** — сервисы, объединяющие связанные операции (`PaymentService`).
- **DTO** — типизированные объекты вместо массивов между слоями (`spatie/laravel-data` или readonly классы).
- **Form Requests** — валидация и авторизация отдельно от контроллера.
- **Query-классы / scopes** — сложные выборки.
- **Events** — побочные эффекты.
- **Модульная структура / domain-oriented** — группировка по доменам (`app/Domain/Billing`, `app/Domain/Orders`) вместо технических слоёв, с явными границами между модулями.
- Для сложного домена — элементы **DDD**: агрегаты, value objects, доменные события.

Главное — выбрать подход и применять его единообразно; не тащить сложную архитектуру в простой CRUD.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Collections и чем LazyCollection отличается от обычной?',
            'source' => 'https://laravel.com/docs/13.x/collections#lazy-collections',
            'lesson' => 'laravel/02-eloquent#Много данных',
            'a' => <<<'MD'
`Illuminate\Support\Collection` — обёртка над массивом с цепочкой методов: `map`, `filter`, `reduce`, `groupBy`, `keyBy`, `pluck`, `sortBy`, `chunk`, `partition`, `sum`, `each`... Eloquent возвращает `Eloquent\Collection` с доп. методами (`load`, `modelKeys`, `find`).

**LazyCollection** построена на генераторах: элементы обрабатываются **по одному**, всё не хранится в памяти.

```php
User::cursor()->filter(fn ($u) => $u->isActive())->each(...); // 1 запрос, модели по одной
User::lazy(1000)->each(...);   // чанками по 1000, итерация по одной
LazyCollection::make(fn () => yield from readLargeFile());
```

Нюанс `cursor()`: он не умеет eager loading, а драйвер MySQL по умолчанию буферизует весь сырой результат в памяти PHP. Поэтому для действительно больших таблиц лучше `lazyById()`.

Для обработки больших таблиц: `chunk()` / `chunkById()` (безопаснее при изменении данных в процессе), `lazyById()`, `cursor()`. Важно: фильтровать на стороне БД (`where`), а не коллекцией после `get()`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как тестировать в Laravel? Pest vs PHPUnit, фейки.',
            'source' => 'https://laravel.com/docs/13.x/testing',
            'lesson' => 'laravel/03-queues-tests#Тесты',
            'a' => <<<'MD'
Laravel поддерживает **PHPUnit** и **Pest** (Pest — надстройка над PHPUnit с функциональным синтаксисом; фреймворк тестов выбирают при создании проекта).

- **Feature-тесты** — HTTP-запросы к приложению: `$this->postJson('/api/orders', [...])->assertCreated()->assertJsonPath('data.id', 1)`.
- **Unit-тесты** — изолированные классы.
- `RefreshDatabase` — транзакция/миграции для чистой БД в каждом тесте; обычно SQLite in-memory или тестовая БД того же типа, что прод.
- **Фабрики** с состояниями: `User::factory()->admin()->has(Post::factory()->count(3))->create()`.
- `actingAs($user)` — аутентификация.
- **Фейки:** `Queue::fake()`, `Event::fake()`, `Mail::fake()`, `Notification::fake()`, `Storage::fake()`, `Http::fake([...])` + `Http::preventStrayRequests()`, `Bus::fake()`.
- Мокинг сервиса: `$this->mock(Gateway::class, fn ($m) => $m->shouldReceive('charge')->once())`.
- Время: `$this->travelTo(...)`, `Carbon::setTestNow()`.
MD,
        ],
    ],
];
