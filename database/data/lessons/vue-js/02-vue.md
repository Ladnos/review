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

## Как это работает

`ref` запоминает, кто его прочитал (`track`), и при записи уведомляет их (`trigger`). `reactive` делает то же через `Proxy`. Обновление экрана откладывается и собирается в одно: чтобы увидеть новый DOM, ждут `await nextTick()`.

## Данные между компонентами

Вниз — `props`, вверх — `emit`. Изменять props в дочернем компоненте нельзя. Для `v-model` на своём компоненте — `defineModel()`. Общее состояние приложения — Pinia, далёким потомкам — `provide` и `inject`.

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

## Мелочи, на которых ловят

- `:key` — устойчивый id, а не индекс: иначе при удалении строки поля ввода «переедут».
- `v-if` убирает элемент, `v-show` прячет через CSS.
- `v-if` и `v-for` на одном элементе не ставят.
- `v-html` с чужим текстом — это XSS.
- Подписки и таймеры снимают в `onUnmounted`.

## Проверь себя

1. Почему деструктуризация `reactive` ломает реактивность?
2. Чем `watch` отличается от `watchEffect`?
3. Когда нужен composable, а когда — store?

## Источники

- [Основы реактивности](https://vuejs.org/guide/essentials/reactivity-fundamentals.html)
- [Наблюдатели](https://vuejs.org/guide/essentials/watchers.html)
- [Composables](https://vuejs.org/guide/reusability/composables.html)
