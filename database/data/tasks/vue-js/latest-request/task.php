<?php

return [
    'title' => 'Показывать только последний ответ',
    'level' => 'middle',
    'language' => 'javascript',
    'minutes' => 30,
    'source' => 'https://developer.mozilla.org/en-US/docs/Web/API/AbortController',
    'lesson' => 'vue-js/01-javascript#Промисы',
    'origin' => ['По мотивам твоего прошлого собеса', ''],
    'q' => <<<'MD'
Пользователь быстро переключает карточки, и ответ на старый запрос приходит **позже** нового: на экране чужие данные. Напишите функцию:

```js
const load = createLatest((id, { signal }) => api.get(id, { signal }), {
    onData, onError, onLoading,
});
load(1); load(2); // onData только для 2
```

- Новый вызов отменяет предыдущий через `AbortController`.
- Устаревший ответ игнорируется, даже если запрос не умеет отменяться.
- Отмена — не ошибка: `onError` не вызывается.
- `onLoading(true)` при старте; `onLoading(false)` — только когда завершился **последний** запрос.
MD,
    'hints' => ['Сохраняйте текущий контроллер в замыкании.', 'После каждого `await` проверяйте, что запрос всё ещё последний.', 'Что сделает `finally { loading = false }` у отменённого запроса?'],
    'rubric' => [
        ['critical', 'Устаревший результат никогда не попадает в `onData`'],
        ['critical', 'Старый `finally` не выключает загрузку нового запроса'],
        ['critical', 'Отмена не показывается как ошибка'],
        ['middle', 'Переносит идею во Vue: `watch` с `onCleanup` или `onWatcherCleanup`'],
        ['plus', 'Понимает: отмена на клиенте не гарантирует, что сервер прекратит работу'],
    ],
    'a' => <<<'MD'
Во Vue то же самое:

```js
watch(() => props.id, async (id, _, onCleanup) => {
    const controller = new AbortController();
    onCleanup(() => controller.abort());
    // запрос с controller.signal, после await — проверка controller.signal.aborted
}, { immediate: true });
```

Главная ловушка — `finally`: отменённый запрос 1 завершится, пока идёт запрос 2, и спрячет индикатор загрузки раньше времени.
MD,
];
