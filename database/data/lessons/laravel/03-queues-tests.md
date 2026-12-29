# Очереди, внешние сервисы, тесты

## Очередь

```php
final class SendReceipt implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    public function __construct(public Order $order) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(Mailer $mailer): void
    {
        if ($this->order->receipt_sent_at !== null) {
            return;
        }
        $mailer->to($this->order->user)->send(new ReceiptMail($this->order));
        $this->order->update(['receipt_sent_at' => now()]);
    }
}
```

- В очередь попадает только id модели, при выполнении она загрузится заново.
- `retry_after` соединения должен быть **больше** `timeout`, иначе задачу возьмёт второй воркер.
- Задача может выполниться дважды: проверка в начале обязательна.
- Упавшие задачи лежат в `failed_jobs`, вернуть их — `queue:retry`.
- После выкладки — `queue:restart`.

Полезное: `ShouldBeUnique` не даёт поставить вторую такую же, `WithoutOverlapping` — выполнять одновременно, `Bus::batch` собирает группу с общим завершением.

**Как это работает.** `dispatch()` кладёт описание задачи в хранилище: таблицу `jobs`, Redis или SQS. Отдельный процесс `php artisan queue:work --queue=high,default` берёт её и выполняет. За тем, чтобы процесс не умер, следит Supervisor, а для Redis есть панель Horizon. Воркер держит код в памяти, поэтому после выкладки его перезапускают.

Метод `failed(Throwable $e)` вызывается, когда попытки кончились. Цепочка `Bus::chain` выполняет задачи по очереди и останавливается на первой ошибке.

## Внешний сервис

```php
$response = Http::timeout(3)->connectTimeout(1)
    ->retry(2, 200, throw: false)
    ->get('https://rating.internal/couriers/7');

$score = $response->successful() ? $response->json('score') : null;
```

По умолчанию таймаут 30 секунд. Ответ 4xx или 5xx **не бросает** исключение, а обрыв соединения бросает `ConnectionException`: здесь его нужно поймать отдельно.

## Тесты

```php
public function test_stranger_cannot_see_order(): void
{
    $order = Order::factory()->create();

    $this->actingAs(User::factory()->create())
        ->getJson("/api/orders/{$order->id}")
        ->assertForbidden();
}

public function test_page_survives_broken_rating_service(): void
{
    Http::fake(['rating.internal/*' => Http::failedConnection()]);

    $this->actingAs($this->courier)->getJson('/api/profile')
        ->assertOk()
        ->assertJsonPath('rating', null);
}
```

- `RefreshDatabase` откатывает базу после каждого теста.
- `Queue::fake()`, `Mail::fake()`, `Event::fake()` проверяют, **что** отправлено, но сам код задачи не выполняют. Для него нужен отдельный тест.
- `Http::preventStrayRequests()` упадёт на настоящем запросе.

Проверяйте поведение и границы: чужой пользователь, пустые данные, сбой сервиса.

**PHPUnit или Pest.** Pest — надстройка над PHPUnit с записью функциями: `it('hides foreign orders', function () { ... })`. Возможности одни, выбирает команда.

**Feature или unit.** Feature-тест шлёт запрос в приложение и проверяет ответ и базу. Unit-тест берёт один класс без фреймворка. В Laravel большинство тестов — feature: ошибки чаще живут на стыках.

Данные готовят фабриками с состояниями: `User::factory()->admin()->has(Post::factory()->count(3))->create()`. Свой сервис подменяют через `$this->mock(Gateway::class, ...)`, время — через `$this->travelTo(...)`.

## Проверь себя

1. Чем `tries` отличается от `maxExceptions`?
2. Задача списывает деньги. Как сделать повтор безопасным?
3. Почему SQLite в тестах может скрыть ошибку, которая будет в PostgreSQL?

## Источники

- [Очереди](https://laravel.com/docs/13.x/queues)
- [HTTP-клиент](https://laravel.com/docs/13.x/http-client)
- [Тестирование](https://laravel.com/docs/13.x/http-tests)
