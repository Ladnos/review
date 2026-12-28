# Путь запроса и контейнер

## От запроса до ответа

1. `public/index.php` создаёт приложение из `bootstrap/app.php`.
2. Регистрируются и загружаются **service providers**: сначала все `register`, потом все `boot`.
3. Запрос проходит глобальные middleware.
4. Роутер находит маршрут, срабатывают middleware маршрута и привязка моделей.
5. Контроллер возвращает ответ, он идёт обратно через те же middleware.
6. Ответ отправлен, выполняются `terminate`-методы.

В `register` только привязывают к контейнеру. Использовать другие сервисы там рано: они могут быть ещё не зарегистрированы.

## Контейнер

Контейнер сам создаёт классы и подставляет зависимости по типам конструктора. Регистрировать нужно только то, о чём он не догадается: интерфейсы и классы со скалярными параметрами.

```php
$this->app->bind(PaymentGateway::class, StripeGateway::class); // новый каждый раз
$this->app->singleton(Metrics::class);                          // один на процесс
$this->app->scoped(CurrentTenant::class);                       // один на запрос или задачу
```

`scoped` спасает в Octane и очередях: singleton переживёт запрос.

**Фасад** — короткая запись `app('cache')->get(...)`. Это не статический класс, поэтому его можно подменить: `Cache::shouldReceive(...)`, `Http::fake()`.

## Тонкий контроллер

```php
public function store(StoreOrderRequest $request, CreateOrder $createOrder): OrderResource
{
    $order = $createOrder->handle($request->user(), $request->validated());

    return new OrderResource($order);
}
```

- **Form Request** — валидация и проверка прав.
- **Action или сервис** — бизнес-логика, транзакция.
- **Resource** — какие поля уйдут наружу.

Репозиторий поверх Eloquent нужен редко: он обычно повторяет методы модели и ничего не добавляет.

## Права

`Gate` — простое правило, **Policy** — правила для модели. Проверка: `Gate::authorize('update', $post)` или `$request->user()->can(...)`. Самая частая дыра — забытая проверка владельца: `/orders/124` открывает чужой заказ (IDOR).

## Проверь себя

1. Чем `bind`, `singleton` и `scoped` отличаются на практике?
2. Где проверить, что заказ принадлежит пользователю?
3. Почему `env()` вне файлов `config/` вернёт `null` в проде?

## Источники

- [Жизненный цикл](https://laravel.com/docs/13.x/lifecycle)
- [Контейнер](https://laravel.com/docs/13.x/container)
- [Авторизация](https://laravel.com/docs/13.x/authorization)
