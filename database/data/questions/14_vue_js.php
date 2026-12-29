<?php

return [
    'slug' => 'vue-js',
    'name' => 'Vue и JavaScript',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Чем отличаются var, let и const?',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Statements/let',
            'lesson' => 'vue-js/01-javascript#Замыкание и var',
            'a' => <<<'MD'
- `var` — область видимости **функции**, всплывает (hoisting) с значением `undefined`, можно переобъявить.
- `let` — **блочная** область видимости, можно переприсвоить. До объявления находится во «временной мёртвой зоне» (TDZ) — обращение бросит `ReferenceError`.
- `const` — блочная, **нельзя переприсвоить**. Но объект/массив внутри можно менять (`const a = []; a.push(1)` работает).

Классическая ловушка: `for (var i = 0; i < 3; i++) setTimeout(() => console.log(i))` выведет `3 3 3`, с `let` — `0 1 2`, потому что `let` создаёт новую привязку на каждой итерации.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое замыкание в JavaScript?',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Closures',
            'lesson' => 'vue-js/01-javascript#Замыкание и var',
            'a' => <<<'MD'
Замыкание — функция, которая **помнит лексическое окружение**, в котором была создана, и имеет доступ к его переменным даже после завершения внешней функции.

```js
function counter() {
  let count = 0;
  return () => ++count;
}
const next = counter();
next(); // 1
next(); // 2
```

Применения: приватные данные, фабрики функций, каррирование, мемоизация, обработчики событий, `debounce`/`throttle`. Минус — можно случайно удерживать в памяти большие объекты.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает Event Loop в JavaScript? Микро- и макрозадачи.',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Execution_model',
            'lesson' => 'vue-js/01-javascript#Event loop',
            'a' => <<<'MD'
JS однопоточен. Event Loop:
1. выполняет синхронный код из **call stack**;
2. когда стек пуст — выполняет **все микрозадачи** (`Promise.then`, `queueMicrotask`, `await`-продолжения, `MutationObserver`);
3. браузер может отрисовать кадр;
4. берёт **одну макрозадачу** (`setTimeout`, `setInterval`, события, I/O) и повторяет.

```js
console.log(1);
setTimeout(() => console.log(2));
Promise.resolve().then(() => console.log(3));
console.log(4);
// 1 4 3 2
```

Долгий синхронный код блокирует интерфейс, тяжёлые вычисления выносят в Web Worker.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Promise, async/await: как работают и как обрабатывать ошибки?',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Using_promises',
            'lesson' => 'vue-js/01-javascript#Промисы',
            'a' => <<<'MD'
Promise — объект результата асинхронной операции в состояниях `pending` → `fulfilled` / `rejected`.

```js
async function load() {
  try {
    const res = await fetch('/api/questions');
    if (!res.ok) throw new Error(res.status);
    return await res.json();
  } catch (e) {
    console.error(e);
  }
}
```

`async` функция всегда возвращает Promise, `await` приостанавливает её до разрешения.

Комбинаторы:
- `Promise.all` — параллельно, падает при первой ошибке;
- `Promise.allSettled` — ждёт все, возвращает статусы;
- `Promise.race` — первый завершившийся;
- `Promise.any` — первый успешный.

Частая ошибка — последовательные `await` в цикле, когда запросы независимы: лучше `await Promise.all(items.map(load))`.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое this в JavaScript и как его значение определяется?',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Operators/this',
            'lesson' => 'vue-js/01-javascript#this',
            'a' => <<<'MD'
`this` определяется **способом вызова** функции:
- метод объекта `obj.fn()` → `obj`;
- обычный вызов `fn()` → `undefined` в strict mode (иначе `window`);
- `new Fn()` → новый объект;
- `fn.call(ctx)`, `fn.apply(ctx)`, `fn.bind(ctx)` → `ctx`;
- в обработчике DOM-события (обычная функция) → элемент.

**Стрелочные функции не имеют своего `this`** — берут его из внешней области. Поэтому их удобно использовать в колбэках, но нельзя использовать как методы, которым нужен `this` объекта, или как конструкторы.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает реактивность во Vue 3?',
            'source' => 'https://vuejs.org/guide/extras/reactivity-in-depth.html',
            'lesson' => 'vue-js/02-vue#Как это работает',
            'a' => <<<'MD'
Vue 3 использует **ES6 Proxy**. `reactive()` оборачивает объект в Proxy:
- при **чтении** свойства (get-ловушка) срабатывает `track` — запоминается, какой эффект (рендер компонента, computed, watch) зависит от этого свойства;
- при **записи** (set-ловушка) срабатывает `trigger` — зависимые эффекты планируются к повторному выполнению.

`ref()` хранит значение в `.value` (getter/setter), подходит для примитивов. В шаблоне `.value` разворачивается автоматически.

Обновления DOM **батчатся** и выполняются асинхронно в следующем тике (`await nextTick()`, чтобы дождаться).

Отличия от Vue 2 (`Object.defineProperty`): реактивно добавление новых свойств и изменение массива по индексу, работают `Map`/`Set`. Нюанс: деструктуризация `reactive` теряет реактивность — нужен `toRefs`.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Чем computed отличается от watch и methods?',
            'source' => 'https://vuejs.org/guide/essentials/computed.html',
            'lesson' => 'vue-js/02-vue#ref, reactive, computed',
            'a' => <<<'MD'
- **computed** — производное значение, **кешируется** и пересчитывается только при изменении зависимостей. Должен быть без побочных эффектов.
- **methods** — функция, выполняется при каждом вызове (в шаблоне — при каждом рендере).
- **watch** — выполняет **побочный эффект** в ответ на изменение (запрос к API, запись в localStorage). Есть `immediate`, `deep`, доступ к старому значению.
- **watchEffect** — запускается сразу и отслеживает все реактивные данные, которые прочитал.

```js
const filtered = computed(() => questions.value.filter(q => q.title.includes(search.value)));
watch(search, (v) => localStorage.setItem('search', v));
```
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Composition API vs Options API. Что такое composables?',
            'source' => 'https://vuejs.org/guide/reusability/composables.html',
            'lesson' => 'vue-js/02-vue#Composition API, composables и Pinia',
            'a' => <<<'MD'
**Options API** — логика раскладывается по опциям `data`, `methods`, `computed`, `watch`. Просто для маленьких компонентов, но код одной фичи разбросан по разным секциям.

**Composition API** (`<script setup>`, `ref`, `computed`, `onMounted`) — логика группируется по смыслу, лучше типизация с TypeScript, переиспользование через **composables**.

```js
// useFetch.js
export function useFetch(url) {
  const data = ref(null), error = ref(null), loading = ref(true);
  fetch(url).then(r => r.json()).then(d => data.value = d)
    .catch(e => error.value = e).finally(() => loading.value = false);
  return { data, error, loading };
}
```

Composable — функция `useXxx`, инкапсулирующая реактивное состояние и логику. Замена миксинам, у которых были конфликты имён и неясное происхождение свойств.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Как компоненты Vue обмениваются данными?',
            'source' => 'https://vuejs.org/guide/components/props.html',
            'lesson' => 'vue-js/02-vue#Данные между компонентами',
            'a' => <<<'MD'
- **props** — от родителя к ребёнку (однонаправленный поток, ребёнок не мутирует props).
- **emits** — событие от ребёнка к родителю: `emit('update', value)`.
- **v-model** на компоненте — props `modelValue` + событие `update:modelValue`; в Vue 3.4+ удобно через `defineModel()`.
- **provide / inject** — передача вглубь дерева без «прокидывания» через каждый уровень.
- **слоты** — передача разметки, scoped slots передают данные обратно в разметку родителя.
- **Pinia** — глобальное состояние (замена Vuex).
- `ref` на компонент + `defineExpose` — прямой доступ к методам ребёнка (использовать осторожно).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Назовите хуки жизненного цикла компонента Vue 3.',
            'source' => 'https://vuejs.org/guide/essentials/lifecycle.html',
            'lesson' => 'vue-js/02-vue#Жизнь компонента',
            'a' => <<<'MD'
- `setup()` / `<script setup>` — до создания (заменяет `beforeCreate`/`created`).
- `onBeforeMount` / `onMounted` — до и после вставки в DOM. В `onMounted` доступны DOM-элементы, здесь подключают сторонние библиотеки.
- `onBeforeUpdate` / `onUpdated` — до и после перерисовки.
- `onBeforeUnmount` / `onUnmounted` — перед удалением: снять слушатели, таймеры, подписки.
- `onActivated` / `onDeactivated` — для `<KeepAlive>`.
- `onErrorCaptured` — перехват ошибок потомков.
- SSR: `onServerPrefetch`.

Запросы к API обычно делают прямо в `setup` или в `onMounted`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Зачем нужен key в v-for? Почему нельзя использовать v-if вместе с v-for?',
            'source' => 'https://vuejs.org/guide/essentials/list.html',
            'lesson' => 'vue-js/02-vue#Мелочи, на которых ловят',
            'a' => <<<'MD'
**key** помогает алгоритму сравнения виртуального DOM понять, какой элемент какой. Без уникального стабильного ключа Vue переиспользует DOM-узлы по позиции, и при вставке/удалении/сортировке состояние (введённый текст в input, состояние дочернего компонента) «переезжает» к другому элементу. Индекс массива как key — плохая идея при изменяемых списках.

**v-if с v-for на одном элементе**: в Vue 3 `v-if` имеет больший приоритет и не видит переменную цикла. Правильно — отфильтровать через `computed` или вынести `v-for` в `<template>`.

**v-if vs v-show:** `v-if` создаёт и уничтожает элемент (дорого переключать), `v-show` переключает `display: none` (дорого при первом рендере, дёшево переключать).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как связать Laravel и Vue? Inertia vs отдельный SPA.',
            'source' => 'https://inertiajs.com/',
            'lesson' => 'vue-js/02-vue#Vue и Laravel: Inertia или отдельный SPA',
            'a' => <<<'MD'
Варианты:

1. **Vue-компоненты в Blade** — «острова» интерактивности на обычных серверных страницах. Просто, но смешанная модель.
2. **Inertia.js** — маршруты и контроллеры остаются в Laravel, но контроллер возвращает `Inertia::render('Users/Index', ['users' => ...])`, а страница — Vue-компонент. API не нужен, авторизация, валидация и редиректы работают как в обычном Laravel. Официальные стартеры Laravel используют Inertia.
3. **Отдельный SPA + API** — Vue (Vite, Vue Router, Pinia) общается с Laravel по JSON API (Sanctum для аутентификации). Подходит, если API нужен ещё и мобильным клиентам, или фронт и бэк делают разные команды.

Сборка в Laravel — **Vite** (`laravel-vite-plugin`, `@vite` в Blade), HMR в разработке.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Pinia и когда нужен стор?',
            'source' => 'https://pinia.vuejs.org/core-concepts/',
            'lesson' => 'vue-js/02-vue#Composition API, composables и Pinia',
            'a' => <<<'MD'
Pinia — официальный стор состояния для Vue 3 (преемник Vuex). Проще: нет мутаций, есть `state`, `getters`, `actions`; отличная поддержка TypeScript и devtools.

```js
export const useCartStore = defineStore('cart', () => {
  const items = ref([]);
  const total = computed(() => items.value.reduce((s, i) => s + i.price, 0));
  function add(item) { items.value.push(item); }
  return { items, total, add };
});
```

Стор нужен для **состояния, разделяемого многими компонентами** (текущий пользователь, корзина, настройки). Локальное состояние формы держат в компоненте. Для простых случаев хватает composable с модульной переменной `ref` (но в SSR это даст общее состояние между запросами).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое гонка запросов (race condition) во Vue и как её закрыть?',
            'source' => 'https://vuejs.org/guide/essentials/watchers.html#side-effect-cleanup',
            'lesson' => 'vue-js/02-vue#Запрос по изменению параметра',
            'origin' => ['По мотивам твоего прошлого собеса', ''],
            'a' => <<<'MD'
Пользователь кликнул на курьера A, через 100 мс — на B. Ответ по A шёл 2 секунды, по B — 200 мс. Последним придёт A и **перезапишет** данные B: на экране открыт B, а показан A.

Решение — отменять предыдущий запрос через `AbortController`:

```js
watch(courierId, async (id, _old, onCleanup) => {
  const controller = new AbortController();
  onCleanup(() => controller.abort()); // сработает при новом id и при размонтировании

  isLoading.value = true;
  error.value = null;
  try {
    profile.value = await api.getProfile(id, { signal: controller.signal });
  } catch (e) {
    if (controller.signal.aborted) return; // отмена — не ошибка
    error.value = e;
  } finally {
    if (!controller.signal.aborted) isLoading.value = false;
  }
}, { immediate: true });
```

**Ловушка в `finally`:** отменённый старый запрос тоже попадёт в `catch` и `finally`. Без проверки `aborted` он сбросит `isLoading = false`, пока новый запрос ещё идёт.

Альтернатива — номер запроса: применять ответ, только если номер последний. Библиотеки вроде TanStack Query решают гонку, кеш и состояния загрузки сами.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что выведет код: порядок Promise, async/await и setTimeout?',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Using_promises',
            'lesson' => 'vue-js/01-javascript#Event loop',
            'origin' => ['Хабр: задачи с реальных собеседований', 'https://habr.com/ru/articles/995600/'],
            'a' => <<<'MD'
```js
async function run() {
  console.log("A");
  await null;
  console.log("B");
}

setTimeout(() => console.log("timeout"), 0);
run();
Promise.resolve().then(() => console.log("then"));
console.log("sync");
// → A
// → sync
// → B
// → then
// → timeout
```

Рассуждать нужно так:
1. Синхронный код: `run()` выполняется сразу **до первого `await`** — `A`; потом `sync`.
2. Микрозадачи по порядку постановки: продолжение после `await` (`B`), затем `then`.
3. Макрозадача: `timeout`, даже с нулевой задержкой.

`async` не делает функцию «фоновой»: её начало выполняется синхронно.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем ref отличается от reactive и что выбрать?',
            'source' => 'https://vuejs.org/guide/essentials/reactivity-fundamentals.html',
            'lesson' => 'vue-js/02-vue#ref, reactive, computed',
            'origin' => ['EnigmAI: вопросы Middle PHP backend', 'https://enigmai.ru/prep/backend-php/middle/'],
            'a' => <<<'MD'
- `ref(value)` — любое значение, в скрипте доступ через `.value`, в шаблоне разворачивается сам.
- `reactive(object)` — только объекты и коллекции, без `.value`.

Ограничения `reactive`:
- нельзя **заменить целиком**: `state = { ... }` или присваивание нового объекта рвёт связь;
- **деструктуризация** примитивных полей теряет реактивность — нужен `toRefs(state)`;
- не принимает примитивы.

Документация Vue рекомендует `ref` как основной способ: он работает одинаково для всего и его легко вернуть из composable. Объект внутри `ref` тоже глубоко реактивен (внутри используется `reactive`). Для больших данных, которые меняются только целиком, — `shallowRef`.
MD,
        ],
    ],
];
