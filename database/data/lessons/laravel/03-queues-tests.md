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

## Проверь себя

1. Чем `tries` отличается от `maxExceptions`?
2. Задача списывает деньги. Как сделать повтор безопасным?
3. Почему SQLite в тестах может скрыть ошибку, которая будет в PostgreSQL?

## Источники

- [Очереди](https://laravel.com/docs/13.x/queues)
- [HTTP-клиент](https://laravel.com/docs/13.x/http-client)
- [Тестирование](https://laravel.com/docs/13.x/http-tests)
