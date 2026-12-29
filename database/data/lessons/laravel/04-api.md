# API на Laravel: от запроса до ответа

## Скелет

```php
Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::apiResource('orders', OrderController::class);
});
```

```php
final class OrderController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            $request->user()->orders()->with('items')->latest('id')->cursorPaginate(20),
        );
    }

    public function store(StoreOrderRequest $request, PlaceOrder $placeOrder): JsonResponse
    {
        $order = $placeOrder($request->user(), $request->validated());

        return OrderResource::make($order)->response()->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return OrderResource::make($order->load('items'));
    }
}
```

Контроллер только соединяет части: проверка — в Form Request, права — в Policy, действие — в отдельном классе, вид ответа — в Resource.

## Привязка моделей к маршруту

Параметр `{order}` и аргумент `Order $order` с тем же именем — и Laravel сам найдёт запись или ответит `404`.

- По другому полю: `/posts/{post:slug}`. Поле по умолчанию меняет `getRouteKeyName()`.
- Вложенно: `/users/{user}/posts/{post:slug}` ищет статью **только среди статей этого пользователя**. Без второго параметра с полем включите это через `->scopeBindings()`.
- Мягко удалённые записи: `->withTrashed()`.

Привязка отвечает на вопрос «есть ли запись», а не «можно ли её видеть». Права проверяют отдельно.

## Проверка данных

```php
final class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ];
    }
}
```

Form Request срабатывает **до** контроллера. Не прошёл `authorize` — `403`. Не прошли правила — `422` с ошибками по полям для API или возврат к форме на сайте. Контроллер берёт `$request->validated()`: там только описанные поля.

`prepareForValidation()` приводит данные в порядок до проверки, `after()` добавляет проверку на несколько полей сразу. Своё правило — класс с интерфейсом `ValidationRule`. При обновлении уникального поля исключают саму запись: `Rule::unique('users')->ignore($user)`.

## Ответ через Resource

Resource решает, **что уйдёт наружу**. Без него в JSON попадёт вся модель, а новая колонка в базе сразу окажется в API.

```php
return [
    'id' => $this->id,
    'email' => $this->when($request->user()?->isAdmin(), $this->email),
    'posts' => PostResource::collection($this->whenLoaded('posts')),
];
```

`whenLoaded` выводит связь, только если её загрузили через `with`. Так Resource не создаёт N+1. Для страниц `OrderResource::collection($paginator)` сам добавит `links` и `meta`.

## Права: самая дорогая ошибка

`Order $order` в аргументах находит **любой** заказ по id. Без `Gate::authorize` или выборки через `$request->user()->orders()` чужой заказ откроет любой вошедший пользователь. Это **IDOR**.

- `403` — «нельзя», `404` — «не нашли». Для чужих записей часто отвечают `404`, чтобы не раскрывать, что они есть: `Response::denyAsNotFound()` в Policy.
- `$request->validated()`, а не `$request->all()`.

## Вход: Sanctum или Passport

**Sanctum** — для своих клиентов. Умеет два способа: cookie-сессия для вашего SPA на том же домене (с защитой CSRF) и токены с правами для мобильного приложения. Токен хранится в базе в виде хеша, его можно отозвать.

**Passport** — полноценный сервер OAuth2. Нужен, когда **чужие** приложения получают доступ от имени ваших пользователей: «Войти через наш сервис».

Правило: нет чужих приложений — берите Sanctum.

## Ошибки

Один формат для всех ошибок. Обработчики ставят в `bootstrap/app.php`:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*'));
    $exceptions->render(fn (InsufficientStock $e) => response()->json(['message' => $e->getMessage()], 409));
})
```

| Код | Когда |
| --- | --- |
| 401 | Не вошёл |
| 403 | Вошёл, но нельзя |
| 404 | Нет такой записи |
| 409 | Противоречит текущему состоянию |
| 422 | Данные не прошли проверку |
| 429 | Слишком часто, смотрите `Retry-After` |

## Повтор запроса

Телефон отправил заказ, связь оборвалась, приложение отправило ещё раз. Чтобы не создать второй заказ, клиент передаёт `Idempotency-Key`, а сервер хранит его с **уникальным индексом** и на повтор возвращает прежний результат. Проверка «есть ли такой ключ» без индекса пропустит два одновременных запроса.

## Ограничение частоты

```php
RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
```

За балансировщиком настройте доверенные прокси (`trustProxies`), иначе у всех клиентов будет один IP.

## Версии и документация

Добавить поле — не ломающее изменение. Удалить, переименовать, поменять тип — ломающее: нужна `/v2` или срок, в течение которого работают оба варианта. Описание в OpenAPI удобно собирать из кода, например через Scramble.

## Проверь себя

1. Где здесь может появиться IDOR и какой тест его поймает?
2. Когда `409`, а когда `422`?
3. Почему проверка `Idempotency-Key` без уникального индекса не спасает?

## Источники

- [API Resources](https://laravel.com/docs/13.x/eloquent-resources)
- [Авторизация](https://laravel.com/docs/13.x/authorization)
- [Ограничение частоты](https://laravel.com/docs/13.x/routing#rate-limiting)
- [Обработка ошибок](https://laravel.com/docs/13.x/errors)
- [OWASP: проверка доступа к объекту](https://owasp.org/API-Security/editions/2023/en/0xa1-broken-object-level-authorization/)
- [Валидация](https://laravel.com/docs/13.x/validation)
- [Привязка моделей](https://laravel.com/docs/13.x/routing#route-model-binding)
- [Sanctum](https://laravel.com/docs/13.x/sanctum)
