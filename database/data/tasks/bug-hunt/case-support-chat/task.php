<?php

return [
    'title' => 'Кейс «Поддержка»: чат обращения',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://laravel.com/docs/13.x/broadcasting#authorizing-channels',
    'lesson' => 'websockets/01-websocket#Безопасность',
    'origin' => ['По формату твоего прошлого собеса', ''],
    'q' => <<<'MD'
Чат между клиентом и поддержкой. Сообщения приходят по WebSocket через Laravel Reverb. Найдите, что сломается и что опасно.

```php
// routes/channels.php
Broadcast::channel('tickets.{id}', fn (User $user, int $id) => true);

class MessageController extends Controller
{
    // GET /api/tickets/{ticketId}/messages
    public function index(Request $request, $ticketId)
    {
        return Message::where('ticket_id', $ticketId)->get()->map(fn ($message) => [
            'id' => $message->id,
            'text' => $message->text,
            'author' => $message->user->name,
        ]);
    }

    // POST /api/tickets/{ticketId}/messages
    public function store(Request $request, $ticketId)
    {
        $path = $request->file('file')
            ->storeAs('public/files', $request->file('file')->getClientOriginalName());

        DB::beginTransaction();
        $message = Message::create($request->all() + ['ticket_id' => $ticketId]);
        broadcast(new MessageSent($message, $path));
        Ticket::find($ticketId)->update(['last_message_at' => now()]);
        DB::commit();

        return $message;
    }
}
```

```vue
<script setup>
import { ref, watch, onMounted } from 'vue'
import axios from 'axios'

const props = defineProps(['ticketId'])
const messages = ref([])

onMounted(async () => {
  const res = await axios.get(`/api/tickets/${props.ticketId}/messages`)
  messages.value = res.data
})

watch(() => props.ticketId, (id) => {
  window.Echo.private(`tickets.${id}`)
    .listen('MessageSent', (e) => messages.value.push(e.message))
}, { immediate: true })
</script>

<template>
  <div v-for="(m, i) in messages" :key="i">
    <b>{{ m.author }}</b> <span v-html="m.text" />
  </div>
</template>
```

**Как проходить**

1. *3 минуты.* Задайте уточняющие вопросы. Ответы есть у интервьюера.
2. *7 минут.* Назовите вслух проблемы в обоих файлах, начиная с самых опасных.
3. *13 минут.* Исправьте бэкенд, потом фронтенд. Точный синтаксис не важен, важна логика.
4. *7 минут.* Ответьте на вопросы про нагрузку и сбои.
MD,
    'hints' => [
        'Я знаю номер чужого обращения. Что мне доступно?',
        'Что будет, если клиент отправит `<img src=x onerror=...>`?',
        'Два человека загрузили `photo.jpg`. А кто-то загрузил `shell.php`?',
        'Когда уходит событие: до фиксации транзакции или после?',
        'Оператор переключился с обращения 1 на 2. Какие сообщения он увидит и на что останется подписан?',
        'Связь пропала на минуту. Где сообщения за эту минуту?',
    ],
    'rubric' => [
        ['critical', 'Канал разрешён всем, и в REST нет проверки доступа: можно читать чужую переписку'],
        ['critical', 'Хранимый XSS через `v-html`: сработает в браузере сотрудника поддержки'],
        ['critical', 'Файл: имя от клиента, нет проверки типа и размера, публичная папка; одноимённые файлы затирают друг друга'],
        ['critical', 'При смене `ticketId` история не загружается, старая подписка не снимается: сообщения из разных обращений смешаются'],
        ['middle', '`$request->all()`: клиент может прислать чужой `user_id` и `ticket_id`; у `+` побеждает левый массив'],
        ['middle', 'Событие уходит до фиксации: нужен `ShouldDispatchAfterCommit` или `afterCommit`'],
        ['middle', '`beginTransaction` без отката при исключении: лучше `DB::transaction()`'],
        ['middle', 'N+1 на авторе и нет постраничной загрузки'],
        ['middle', 'Без файла запрос упадёт: `file()` вернёт `null`'],
        ['middle', 'После обрыва связи нужно догрузить пропущенное по последнему `id`; повторы отсеять по `id`'],
        ['plus', '`key` по индексу ломается при догрузке старых сообщений сверху'],
    ],
    'a' => <<<'MD'
**Ответы на уточняющие вопросы**

- В обращении бывает до 5000 сообщений, файл необязателен.
- Клиент видит только свои обращения, сотрудник поддержки — все.
- Связь на телефоне часто рвётся.

**Правка бэкенда**

```php
Broadcast::channel('tickets.{ticket}', fn (User $user, Ticket $ticket): bool => $user->can('view', $ticket));

public function index(Ticket $ticket): AnonymousResourceCollection
{
    Gate::authorize('view', $ticket);

    return MessageResource::collection($ticket->messages()->with('user:id,name')->latest('id')->cursorPaginate(50));
}

public function store(StoreMessageRequest $request, Ticket $ticket): MessageResource
{
    Gate::authorize('reply', $ticket);
    // store() сам придумывает имя файла, диск local закрыт от прямых ссылок.
    $path = $request->file('file')?->store("tickets/{$ticket->id}", 'local');

    $message = DB::transaction(function () use ($request, $ticket, $path): Message {
        $message = $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'text' => $request->validated('text'),
            'file' => $path,
        ]);
        $ticket->update(['last_message_at' => now()]);

        return $message;
    });

    MessageSent::dispatch($message);

    return new MessageResource($message);
}
```

В `StoreMessageRequest`: `'file' => ['nullable', File::types(['jpg', 'png', 'pdf'])->max('10mb')]`. Отдавать файл — отдельным маршрутом с той же проверкой прав.

**Правка фронтенда**

```js
watch(() => props.ticketId, async (id, _old, onCleanup) => {
  const controller = new AbortController()
  onCleanup(() => {
    controller.abort()
    window.Echo.leave(`tickets.${id}`)
  })

  messages.value = []
  error.value = null
  // Сначала подписка, потом история: иначе потеряются сообщения между ними.
  window.Echo.private(`tickets.${id}`).listen('MessageSent', (e) => addMessages([e.message]))
  try {
    const { data } = await axios.get(`/api/tickets/${id}/messages`, { signal: controller.signal })
    addMessages(data.data)
  } catch (e) {
    if (!axios.isCancel(e)) error.value = 'Не удалось загрузить сообщения'
  }
}, { immediate: true })

function addMessages(items) {
  const byId = new Map([...messages.value, ...items].map((m) => [m.id, m]))
  messages.value = [...byId.values()].sort((a, b) => a.id - b.id)
}
```

В шаблоне — `{{ m.text }}` вместо `v-html` и `:key="m.id"`. `onCleanup` вызывают до первого `await`.

**Вопросы на развитие**

- *10 000 открытых чатов?* Серверов Reverb несколько, между ними Redis; событие уходит через очередь.
- *Сообщение ушло дважды из-за плохой связи?* Клиент создаёт `uuid` сообщения, в базе на нём уникальный индекс.
- *Как показать «печатает…»?* Клиентским событием (`whisper`), без записи в базу.
MD,
];
