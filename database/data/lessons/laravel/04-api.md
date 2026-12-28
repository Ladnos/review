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

## Права: самая дорогая ошибка

`Order $order` в аргументах находит **любой** заказ по id. Без `Gate::authorize` или выборки через `$request->user()->orders()` чужой заказ откроет любой вошедший пользователь. Это **IDOR**.

- `403` — «нельзя», `404` — «не нашли». Для чужих записей часто отвечают `404`, чтобы не раскрывать, что они есть: `Response::denyAsNotFound()` в Policy.
- `$request->validated()`, а не `$request->all()`.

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
