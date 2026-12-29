# Vue 3: реактивность и запросы

## ref, reactive, computed

```vue
<script setup>
import { computed, ref } from 'vue'

const props = defineProps({ price: { type: Number, required: true } })
const qty = ref(1)
const total = computed(() => props.price * qty.value)
</script>

<template>
  <button @click="qty++">{{ qty }} шт. — {{ total }} ₽</button>
</template>
```

- `ref` — для любого значения, в скрипте через `.value`. Берите его по умолчанию.
- `reactive` — только для объектов; теряет реактивность, если его разобрать на переменные.
- `computed` — значение, которое **выводится** из других. Кешируется. Менять в нём что-то нельзя.
- `watch` — **побочный эффект**: запрос, сохранение. Если `watch` только пишет в другую переменную, почти всегда нужен `computed`.

**Что выбрать.** У `reactive` три ограничения: только объекты, нельзя заменить целиком (`state = {...}` рвёт связь), при разборе на переменные нужна `toRefs`. `ref` работает одинаково для всего, поэтому документация советует его. Большие данные, которые меняются только целиком, кладут в `shallowRef`.

**computed, метод или watch.** Метод в шаблоне выполняется при каждом обновлении экрана. `computed` помнит результат, пока зависимости те же. `watch` нужен для действия: сохранить, запросить. `watchEffect` запускается сразу и сам замечает всё, что прочитал.

## Как это работает

`ref` запоминает, кто его прочитал (`track`), и при записи уведомляет их (`trigger`). `reactive` делает то же через `Proxy`. Обновление экрана откладывается и собирается в одно: чтобы увидеть новый DOM, ждут `await nextTick()`.

Proxy — объект-посредник: он видит каждое чтение и каждую запись. Поэтому Vue 3 замечает новые свойства и `list[0] = x`, а Vue 2 со своим `Object.defineProperty` этого не умел.

## Жизнь компонента

1. `<script setup>` выполняется **один раз**, до появления на странице. Здесь обычно и начинают запрос.
2. `onMounted` — элементы на месте. Подключают графики, карты, ставят фокус.
3. `onUpdated` — экран перерисован.
4. `onUnmounted` — убирают за собой: таймеры, подписки, слушатели.

Внутри `<KeepAlive>` компонент не удаляется, а засыпает: `onActivated` и `onDeactivated`. Ошибки потомков ловит `onErrorCaptured`.

Проверка на собеседовании: «поставили `setInterval` в `onMounted` и ушли со страницы, что будет?» Он продолжит работать, пока его не остановят.

## Данные между компонентами

Вниз — `props`, вверх — `emit`. Изменять props в дочернем компоненте нельзя. Для `v-model` на своём компоненте — `defineModel()`. Общее состояние приложения — Pinia, далёким потомкам — `provide` и `inject`.

Кусок разметки передают через слот. Прямой доступ к методу ребёнка даёт `ref` вместе с `defineExpose`, но это крайний случай.

## Composition API, composables и Pinia

**Options API** раскладывает код по полкам: `data`, `methods`, `watch`. В большом компоненте одна функция разбросана по всем четырём. **Composition API** позволяет держать вместе то, что про одно, и вынести это в функцию.

**Composable** — такая функция: `useOnline()`, `usePagination()`. Внутри реактивное состояние и логика, каждый вызов даёт **своё** состояние. Раньше ту же роль играли миксины, но у них сталкивались имена и было непонятно, откуда взялось свойство.

**Pinia** хранит состояние, **общее** для многих компонентов: пользователь, корзина.

```js
export const useCartStore = defineStore('cart', () => {
    const items = ref([]);
    const total = computed(() => items.value.reduce((sum, item) => sum + item.price, 0));
    const add = (item) => items.value.push(item);

    return { items, total, add };
});
```

Выбор: нужно одной форме — `ref` в компоненте. Нужна та же **логика** в разных местах — composable. Нужны те же **данные** — store. Ответы сервера в store не кладут, для них есть TanStack Query.

## Запрос по изменению параметра

Быстро переключили карточку — ответы пришли не по порядку. Решение:

```js
watch(() => props.id, async (id, _, onCleanup) => {
    const controller = new AbortController()
    onCleanup(() => controller.abort())
    loading.value = true
    error.value = null
    try {
        const response = await fetch(`/api/items/${id}`, { signal: controller.signal })
        if (!response.ok) throw new Error(`HTTP ${response.status}`)
        item.value = await response.json()
    } catch (e) {
        if (!controller.signal.aborted) error.value = e
    } finally {
        if (!controller.signal.aborted) loading.value = false
    }
}, { immediate: true })
```

У экрана с данными **четыре** состояния: загрузка, ошибка, пусто, данные.

**Почему проверка в `finally`.** Отменённый запрос тоже доходит до `catch` и `finally`. Без проверки он выключит индикатор загрузки, пока новый запрос ещё идёт. Другой способ закрыть гонку — номер запроса: применять ответ, только если он последний.

## Мелочи, на которых ловят

- `:key` — устойчивый id, а не индекс: иначе при удалении строки поля ввода «переедут».
- `v-if` убирает элемент, `v-show` прячет через CSS.
- `v-if` и `v-for` на одном элементе не ставят.
- `v-html` с чужим текстом — это XSS.
- Подписки и таймеры снимают в `onUnmounted`.

Почему так с `key`: Vue сравнивает старый и новый список и по ключу понимает, какая строка осталась той же. С индексом после удаления первой строки «той же» окажется соседняя, и введённый текст попадёт к чужой записи. А `v-if` рядом с `v-for` выполняется **раньше** и не видит переменной цикла: отфильтруйте список через `computed`.

## Vue и Laravel: Inertia или отдельный SPA

| | Inertia | Отдельный SPA и API |
| --- | --- | --- |
| Маршруты | в Laravel | в Vue Router |
| Данные | контроллер отдаёт `props` странице | JSON API |
| Вход, ошибки формы | обычные средства Laravel | Sanctum, коды `401` и `422` |
| Когда | один сайт, одна команда | есть мобильное приложение или две команды |

Контроллер с Inertia возвращает `Inertia::render('Orders/Index', ['orders' => ...])`, и отдельного API писать не нужно. Помните: `props` видны в браузере, поэтому лишние поля модели туда не кладут.

Третий вариант — отдельные компоненты Vue внутри страниц Blade, когда интерактива мало. Собирает всё Vite.

## Проверь себя

1. Почему деструктуризация `reactive` ломает реактивность?
2. Чем `watch` отличается от `watchEffect`?
3. Когда нужен composable, а когда — store?

## Источники

- [Основы реактивности](https://vuejs.org/guide/essentials/reactivity-fundamentals.html)
- [Наблюдатели](https://vuejs.org/guide/essentials/watchers.html)
- [Composables](https://vuejs.org/guide/reusability/composables.html)
- [Жизненный цикл](https://vuejs.org/guide/essentials/lifecycle.html)
- [Pinia](https://pinia.vuejs.org/core-concepts/)
- [Inertia](https://inertiajs.com/)
