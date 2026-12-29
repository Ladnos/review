<?php

return [
    'title' => 'Кейс «Мероприятие»: последнее место',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://laravel.com/docs/13.x/database#database-transactions',
    'lesson' => 'db/04-transactions#Lost update',
    'origin' => ['По формату твоего прошлого собеса', ''],
    'q' => <<<'MD'
Запись на мероприятия по всей стране. На популярном концерте 100 мест, а записалось 104 человека. Ещё часть напоминаний приходит ночью.

```php
class BookingController extends Controller
{
    public function store(Request $request, Event $event)
    {
        if ($event->bookings()->count() >= $event->capacity) {
            abort(500, 'Мест нет');
        }

        if ($event->starts_at < date('Y-m-d H:i:s')) {
            abort(500, 'Уже началось');
        }

        $booking = new Booking();
        $booking->forceFill($request->all());
        $booking->event_id = $event->id;
        $booking->save();

        SendReminder::dispatch($booking)->delay(
            Carbon::parse($event->starts_at)->subHour()
        );

        return $booking->load('event', 'user');
    }

    public function destroy(Booking $booking)
    {
        $booking->delete();

        return response()->noContent();
    }
}

class SendReminder implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function handle(): void
    {
        Mail::to($this->booking->user)->send(new Reminder($this->booking));
    }
}
```

```vue
<script setup>
import { ref } from 'vue'
import axios from 'axios'

const props = defineProps(['event'])
const booked = ref(props.event.is_booked)

async function toggle() {
  booked.value = !booked.value
  props.event.free_seats += booked.value ? -1 : 1

  if (booked.value) {
    await axios.post(`/api/events/${props.event.id}/bookings`, { user_id: window.userId })
  } else {
    await axios.delete(`/api/bookings/${props.event.booking_id}`)
  }
}
</script>

<template>
  <p>Начало: {{ new Date(event.starts_at).toLocaleString() }}</p>
  <button @click="toggle">{{ booked ? 'Отменить' : 'Записаться' }}</button>
  <span>Свободно: {{ event.free_seats }}</span>
</template>
```

**Как проходить**

1. *3 минуты.* Задайте уточняющие вопросы. Ответы есть у интервьюера.
2. *7 минут.* Назовите вслух проблемы в обоих файлах, начиная с самых опасных.
3. *13 минут.* Исправьте бэкенд, потом фронтенд. Точный синтаксис не важен, важна логика.
4. *7 минут.* Ответьте на вопросы про нагрузку и сбои.
MD,
    'hints' => [
        'Два запроса одновременно прочитали «99 из 100». Что дальше?',
        'Могу ли я записать другого человека? А отменить чужую запись?',
        '19:00 во Владивостоке и 19:00 в Москве лежат в базе одинаково. Когда уйдёт напоминание?',
        'Человек отменил запись. Что сделает уже отложенная задача?',
        'Сервер ответил «мест нет». Что на экране?',
        'Нажали «Записаться» и сразу «Отменить». Какой `booking_id` уйдёт?',
    ],
    'rubric' => [
        ['critical', 'Гонка между проверкой мест и вставкой: блокировка строки мероприятия или атомарный счётчик'],
        ['critical', '`forceFill($request->all())`: можно записать другого человека и заполнить любые поля'],
        ['critical', '`destroy` не проверяет владельца'],
        ['critical', 'Время без часового пояса сравнивается с UTC: напоминания и проверка начала сдвинуты'],
        ['critical', 'Оптимистичное обновление без отката: при ошибке экран врёт'],
        ['middle', 'Нет уникального индекса `(event_id, user_id)`: двойной клик даст две записи'],
        ['middle', '`500` вместо `409` или `422`: бизнес-отказ выглядит как поломка'],
        ['middle', 'Напоминание проверяет актуальность: запись отменена, мероприятие перенесено'],
        ['middle', '`booking_id` после записи не обновляется: сразу отменить нельзя'],
        ['middle', 'Компонент меняет `props`'],
        ['plus', 'При удалённой модели задача упадёт с `ModelNotFoundException`: `#[DeleteWhenMissingModels]`'],
    ],
    'a' => <<<'MD'
**Ответы на уточняющие вопросы**

- `starts_at` сохраняли как местное время города, без часового пояса. Сервер работает в UTC.
- Один человек может занять только одно место.
- Мероприятие иногда переносят или отменяют.

**Правка бэкенда**

```php
public function store(Request $request, Event $event): JsonResponse
{
    $booking = DB::transaction(function () use ($request, $event): Booking {
        // Все, кто записывается на это мероприятие, выстраиваются в очередь на этой строке.
        $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
        abort_if($event->starts_at->isPast(), 422, 'Мероприятие уже началось');

        $own = $event->bookings()->firstWhere('user_id', $request->user()->id);
        if ($own) {
            return $own;
        }
        abort_if($event->bookings()->count() >= $event->capacity, 409, 'Мест нет');

        return $event->bookings()->create(['user_id' => $request->user()->id]);
    });

    return response()->json(['id' => $booking->id], 201);
}

public function destroy(Booking $booking): Response
{
    Gate::authorize('delete', $booking);
    $booking->delete();

    return response()->noContent();
}
```

Уникальный индекс `(event_id, user_id)` остаётся последней защитой.

Время: храните момент в UTC и отдельно пояс города (`Asia/Vladivostok`). Сравнивайте в UTC, показывайте в поясе мероприятия.

Напоминания проще отправлять не отложенной задачей, а командой по расписанию: раз в минуту найти записи, до которых остался час и у которых нет отметки об отправке. Перенос и отмена учитываются сами.

**Правка фронтенда**

```js
const emit = defineEmits(['changed'])
const bookingId = ref(props.event.booking_id)

async function toggle() {
  if (isSending.value) return
  isSending.value = true
  error.value = null
  try {
    if (bookingId.value) {
      await axios.delete(`/api/bookings/${bookingId.value}`)
      bookingId.value = null
    } else {
      bookingId.value = (await axios.post(`/api/events/${props.event.id}/bookings`)).data.id
    }
    emit('changed')
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Не получилось. Попробуйте ещё раз.'
  } finally {
    isSending.value = false
  }
}
```

Экран меняется после ответа сервера: для последнего места это честнее, чем оптимистичное обновление.

**Вопросы на развитие**

- *Старт продаж: 5000 человек в секунду на одно мероприятие?* Очередь на одной строке станет узким местом. Дальше — счётчик мест в Redis или виртуальная очередь, а база подтверждает.
- *Место держится 10 минут до оплаты?* Статус `held` и `held_until`; просроченные брони не считаются занятыми.
- *Почему не `Cache::lock`?* Он работает, но блокировка живёт отдельно от транзакции: истечёт раньше — гонка вернётся. Строка в базе надёжнее.
MD,
];
