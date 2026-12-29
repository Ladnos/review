<?php

return [
    'title' => 'Код-ревью: задача очереди',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 25,
    'source' => 'https://laravel.com/docs/13.x/queues',
    'lesson' => 'laravel/03-queues-tests#Очередь',
    'q' => <<<'MD'
После акции часть клиентов получила бонус дважды, а кто-то не получил совсем. Найдите причины.

```php
class AccrueBonus implements ShouldQueue
{
    use Queueable;

    public $timeout = 120; // retry_after соединения redis = 90

    public function __construct(public Order $order, public float $percent) {}

    public function handle(): void
    {
        $user = $this->order->user;
        $user->bonus += $this->order->total * $this->percent / 100;
        $user->save();

        Http::post('https://crm.example/bonus', ['user' => $user->id, 'bonus' => $user->bonus]);

        Mail::to($user)->send(new BonusMail($this->order));
    }
}

// в контроллере
DB::transaction(function () use ($data) {
    $order = Order::create($data);
    AccrueBonus::dispatch($order, 5);
});
```
MD,
    'hints' => ['Что произойдёт, если CRM ответит ошибкой соединения после `save()`?', 'Сравните `timeout` и `retry_after`.', 'Когда воркер увидит заказ, если задача ушла внутри транзакции?'],
    'rubric' => [
        ['critical', 'Повтор начислит бонус ещё раз: нужна отметка о начислении с уникальным индексом'],
        ['critical', '`timeout` больше `retry_after`: задачу возьмёт второй воркер'],
        ['critical', 'Отправка внутри транзакции: воркер может не найти заказ. Нужен `afterCommit`'],
        ['critical', '`bonus +=` и `save()` теряют обновления: `increment` или блокировка'],
        ['middle', 'Начисление, CRM и письмо — разные задачи: сбой одной не должен повторять остальные'],
        ['middle', 'Нет таймаута запроса и проверки ответа CRM'],
        ['plus', 'Деньги во float; нет `tries` и `backoff`; нет обработки в `failed()`'],
    ],
    'a' => <<<'MD'
**Дважды.** После `save()` упал запрос к CRM, очередь повторила всю задачу. Или задача шла дольше 90 секунд, и её взял второй воркер, пока первый ещё работал.

**Ни разу.** Воркер взял задачу до `COMMIT`, не нашёл заказ и получил `ModelNotFoundException`. Или два заказа одного клиента обработались одновременно, и второй `save()` затёр первый.

**Как исправить:**

- таблица `bonus_accruals` с `UNIQUE(order_id)`; запись в неё и `increment('bonus', $amount)` — в одной транзакции;
- `AccrueBonus::dispatch(...)->afterCommit()`;
- `timeout` меньше `retry_after`;
- CRM и письмо — отдельными задачами, CRM с ключом идемпотентности;
- суммы — целые копейки.
MD,
];
