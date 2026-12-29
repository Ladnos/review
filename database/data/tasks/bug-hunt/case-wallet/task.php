<?php

return [
    'title' => 'Кейс «Кошелёк»: пополнение и вывод денег',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://laravel.com/docs/13.x/queries#pessimistic-locking',
    'lesson' => 'laravel/02-eloquent#Транзакции',
    'origin' => ['По формату твоего прошлого собеса', ''],
    'q' => <<<'MD'
Страница кошелька. Пополнение подтверждает платёжная система: она присылает вебхук. Вывод запрашивает сам пользователь. Представьте, что это pull request, который завтра уйдёт в прод.

```php
class WalletController extends Controller
{
    // POST /webhooks/payment, маршрут без авторизации
    public function webhook(Request $request)
    {
        $user = User::find($request->user_id);
        $user->balance += $request->amount;
        $user->save();

        Mail::to($user)->send(new BalanceToppedUp($request->amount));

        return response()->json(['ok' => true]);
    }

    // POST /api/wallet/withdraw
    public function withdraw(Request $request)
    {
        $user = $request->user();

        if ($user->balance < $request->amount) {
            return response()->json(['error' => 'Недостаточно средств']);
        }

        $response = Http::post('https://bank.internal/payouts', [
            'card' => $request->card,
            'amount' => $request->amount,
        ]);

        $user->balance = $user->balance - $request->amount;
        $user->save();

        Log::info('withdraw', $request->all());

        return response()->json($user);
    }
}
```

```vue
<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'

const balance = ref(0)
const amount = ref('')
const card = ref('')
const message = ref('')

onMounted(async () => {
  balance.value = (await axios.get('/api/wallet')).data.balance
})

async function withdraw() {
  balance.value -= amount.value
  axios.post('/api/wallet/withdraw', { amount: amount.value, card: card.value })
  message.value = 'Деньги отправлены'
}
</script>

<template>
  <p>Баланс: {{ balance }}</p>
  <input v-model="amount"> <input v-model="card">
  <button @click="withdraw">Вывести</button>
  <p>{{ message }}</p>
</template>
```

**Как проходить**

1. *3 минуты.* Задайте уточняющие вопросы. Ответы есть у интервьюера.
2. *7 минут.* Назовите вслух проблемы в обоих файлах, начиная с самых опасных.
3. *13 минут.* Исправьте бэкенд, потом фронтенд. Точный синтаксис не важен, важна логика.
4. *7 минут.* Ответьте на вопросы про нагрузку и сбои.
MD,
    'hints' => [
        'Кто угодно может отправить POST на адрес вебхука. Что он получит?',
        'Платёжная система прислала один и тот же вебхук дважды. Какой станет баланс?',
        'Пользователь нажал «Вывести» в двух вкладках одновременно. Проследите обе ветки по строкам.',
        'Банк принял выплату, но ответил таймаутом. Что записано у нас?',
        'Что произойдёт при `amount = -1000`?',
        'Что увидит пользователь, если сервер вернул ошибку?',
    ],
    'rubric' => [
        ['critical', 'Вебхук не проверяет подпись: баланс может пополнить кто угодно'],
        ['critical', 'Повторный вебхук начислит деньги ещё раз: нужен `payment_id` с уникальным индексом'],
        ['critical', 'Гонка: проверка и списание не атомарны, два запроса выведут деньги дважды'],
        ['critical', 'Нет валидации: отрицательная сумма увеличит баланс'],
        ['critical', 'Ответ банка не проверен, вызов без таймаута; результат таймаута неизвестен — нужен ключ идемпотентности и статус выплаты'],
        ['critical', 'Фронтенд не ждёт ответа и всегда пишет «Деньги отправлены»; двойной клик не заблокирован'],
        ['middle', 'Номер карты попадает в лог через `$request->all()`'],
        ['middle', 'Ошибка уходит с кодом `200`: axios посчитает её успехом'],
        ['middle', '`v-model` на `input` даёт строку: нужен `v-model.number`, а сумма вводится в рублях, хотя баланс в копейках'],
        ['middle', '`find` может вернуть `null`; письмо отправляется прямо в запросе; модель пользователя уходит целиком'],
        ['plus', 'Предлагает журнал операций вместо одного числа `balance`'],
    ],
    'a' => <<<'MD'
**Ответы на уточняющие вопросы**

- Платёжная система повторяет вебхук, пока не получит `200`, иногда присылает его дважды. В теле есть `payment_id`, в заголовке — подпись.
- Банк отвечает от 1 до 20 секунд, поддерживает ключ идемпотентности.
- `balance` хранится в копейках.

**Правка бэкенда**

```php
public function webhook(Request $request, PaymentSignature $signature): Response
{
    abort_unless($signature->isValid($request), 403);
    $data = $request->validate([
        'payment_id' => ['required', 'string'],
        'user_id' => ['required', 'integer', 'exists:users,id'],
        'amount' => ['required', 'integer', 'min:1'],
    ]);

    DB::transaction(function () use ($data): void {
        // Уникальный индекс на payment_id: повтор вернёт 0 вставленных строк.
        $isNew = DB::table('payments')->insertOrIgnore($data) === 1;
        if ($isNew) {
            User::whereKey($data['user_id'])->increment('balance', $data['amount']);
        }
    });

    return response()->noContent(200);
}

public function withdraw(WithdrawRequest $request): JsonResponse
{
    $payout = DB::transaction(function () use ($request): ?Payout {
        // Проверка и списание одним запросом: гонка невозможна.
        $charged = User::whereKey($request->user()->id)
            ->where('balance', '>=', $request->integer('amount'))
            ->decrement('balance', $request->integer('amount'));

        return $charged ? $request->user()->payouts()->create([
            'amount' => $request->integer('amount'),
            'card_token' => $request->string('card_token'),
            'idempotency_key' => (string) Str::uuid(),
            'status' => 'pending',
        ]) : null;
    });

    abort_if($payout === null, 422, 'Недостаточно средств');
    SendPayout::dispatch($payout)->afterCommit();

    return response()->json(['id' => $payout->id, 'status' => $payout->status], 202);
}
```

Запрос в банк уходит в очередь с таймаутом и ключом идемпотентности. Точный отказ возвращает деньги. **Таймаут — это «не знаем»**: возвращать деньги сразу нельзя, нужно спросить у банка статус.

**Правка фронтенда**

```js
async function withdraw() {
  if (isSending.value) return
  isSending.value = true
  message.value = ''
  try {
    await axios.post('/api/wallet/withdraw', { amount: Math.round(amount.value * 100), card_token: cardToken.value })
    message.value = 'Заявка принята'
    await loadBalance()
  } catch (e) {
    message.value = e.response?.data?.message ?? 'Не удалось отправить. Попробуйте позже.'
  } finally {
    isSending.value = false
  }
}
```

Кнопке нужен `:disabled="isSending"`. Это удобство, а не защита: дубль всё равно должен останавливать сервер.

**Вопросы на развитие**

- *Баланс не сошёлся. Как искать?* Нужен журнал операций: каждая строка — изменение, баланс равен их сумме.
- *Вебхуков 1000 в секунду?* Сохранить и сразу ответить `200`, обработать в очереди.
- *Нужна ли блокировка `lockForUpdate`?* Она тоже решает гонку. Условный `UPDATE` короче, блокировка удобнее, когда между чтением и записью есть логика.
MD,
];
