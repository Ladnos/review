<?php

return [
    'title' => 'Кейс «Курьер», часть 3: почини компонент Vue',
    'level' => 'middle',
    'type' => 'review',
    'language' => 'javascript',
    'minutes' => 35,
    'source' => 'https://vuejs.org/guide/essentials/watchers.html#side-effect-cleanup',
    'lesson' => 'vue-js/02-vue#Запрос по изменению параметра',
    'origin' => ['По мотивам твоего прошлого собеса', ''],
    'q' => <<<'MD'
Найдите проблемы и перепишите компонент.

```vue
<script setup>
import { ref, watch } from 'vue'
import axios from 'axios'

const props = defineProps(['courierId'])
const courier = ref(null)
const loading = ref(false)
const avgIncome = ref(0)

watch(() => props.courierId, async (id) => {
  loading.value = true
  try {
    const res = await axios.get('/api/couriers/' + id)
    courier.value = res.data
  } catch (e) {
    console.log(e)
  }
  loading.value = false
})

watch(courier, (c) => {
  avgIncome.value = c.earned_cents / c.total
})
</script>

<template>
  <div v-if="loading">Загрузка…</div>
  <h1>{{ courier.name }}</h1>
  <p>В среднем за доставку: {{ avgIncome }}</p>
  <div v-for="d in courier.recent">{{ d.address }}</div>
</template>
```

Пользователь быстро щёлкает по списку курьеров — что он увидит?
MD,
    'hints' => ['Что вернётся первым: запрос курьера 1 или 2?', 'Сработает ли `watch` при первом показе?', 'Чему равно `courier` в шаблоне до ответа?', 'Какие состояния экрана забыты?'],
    'rubric' => [
        ['critical', 'Гонка ответов: нужна отмена через `onCleanup` и `AbortController`'],
        ['critical', 'Нет `immediate: true`: первый курьер не загрузится'],
        ['critical', 'Шаблон падает на `courier.name`, пока `courier` равен `null`'],
        ['critical', 'Ошибка проглочена: пользователь ничего не узнает'],
        ['middle', '`avgIncome` — это `computed`, и он не должен делить на ноль'],
        ['middle', 'При отмене старый запрос не должен выключать `loading` нового'],
        ['middle', 'Есть `:key` у списка, запрос вынесен в composable'],
        ['middle', 'Копейки переводятся в рубли только при выводе'],
        ['plus', 'Предлагает заглушку-скелет, повтор запроса или TanStack Query'],
    ],
    'a' => <<<'MD'
Ядро исправления:

```js
export function useCourier(courierId) {
  const courier = ref(null)
  const error = ref(null)
  const loading = ref(false)

  watch(courierId, async (id, _, onCleanup) => {
    const controller = new AbortController()
    onCleanup(() => controller.abort())

    courier.value = null
    error.value = null
    loading.value = true
    try {
      courier.value = await fetchCourier(id, controller.signal)
    } catch (e) {
      if (!controller.signal.aborted) error.value = 'Не удалось загрузить курьера'
    } finally {
      if (!controller.signal.aborted) loading.value = false
    }
  }, { immediate: true })

  return { courier, error, loading }
}
```

В компоненте: `useCourier(() => props.courierId)` и `const avgIncome = computed(() => courier.value?.total ? courier.value.earned_cents / courier.value.total : null)`.

`fetchCourier` передаёт `signal` в axios или fetch. Оба при отмене отклоняют промис, поэтому строка с присваиванием не выполнится.
MD,
];
