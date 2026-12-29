<?php

return [
    'title' => 'Кейс «Импорт товаров»: файл на 200 000 строк',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://laravel.com/docs/13.x/queues',
    'lesson' => 'laravel/02-eloquent#Много данных',
    'origin' => ['По формату твоего прошлого собеса', ''],
    'q' => <<<'MD'
Поставщик загружает CSV с ценами. На тестовом файле из 50 строк всё работает. В проде магазин жалуется на ошибку `504` и на то, что часть цен старая.

```php
class ImportController extends Controller
{
    public function store(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $lines = file($request->file('csv')->getPathname());

        foreach ($lines as $line) {
            [$sku, $name, $price, $category] = explode(',', $line);

            try {
                Product::updateOrCreate(
                    ['sku' => $sku],
                    [
                        'name' => $name,
                        'price' => (float) $price,
                        'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    ],
                );
            } catch (\Exception $e) {
                continue;
            }

            Cache::flush();
        }

        return response()->json(['imported' => count($lines)]);
    }
}
```

```vue
<script setup>
import { ref } from 'vue'
import axios from 'axios'

const progress = ref(0)
const done = ref(false)

async function upload(event) {
  const form = new FormData()
  form.append('csv', event.target.files[0])

  setInterval(async () => {
    progress.value = (await axios.get('/api/import/progress')).data.percent
  }, 200)

  await axios.post('/api/import', form)
  done.value = true
}
</script>

<template>
  <input type="file" @change="upload">
  <p v-if="!done">Загружено {{ progress }}%</p>
  <p v-else>Готово!</p>
</template>
```

**Как проходить**

1. *3 минуты.* Задайте уточняющие вопросы. Ответы есть у интервьюера.
2. *7 минут.* Назовите вслух проблемы в обоих файлах, начиная с самых опасных.
3. *13 минут.* Исправьте бэкенд, потом фронтенд. Точный синтаксис не важен, важна логика.
4. *7 минут.* Ответьте на вопросы про нагрузку и сбои.
MD,
    'hints' => [
        'Сколько запросов к базе сделает файл на 200 000 строк?',
        'Кто оборвёт запрос раньше: PHP или nginx? Что `set_time_limit` с этим сделает?',
        'Как `explode` разберёт строку `A1,"Чай, чёрный",100,Напитки`?',
        'Что узнает поставщик о строках с ошибками?',
        'Что ещё лежит в кеше, который очищает `Cache::flush()`?',
        'Сколько таймеров работает после трёх загрузок? Когда они остановятся?',
    ],
    'rubric' => [
        ['critical', 'Долгая работа внутри HTTP-запроса: nginx ответит `504`; файл нужно сохранить и обработать в очереди'],
        ['critical', '`catch` с `continue` прячет ошибки, а в ответе `imported` — все строки'],
        ['critical', '`Cache::flush()` на каждой строке стирает весь кеш приложения, а при общем хранилище — и чужие данные'],
        ['critical', '`setInterval` никогда не останавливается: ни после конца, ни после ухода со страницы'],
        ['middle', 'Два–четыре запроса на строку: нужен `upsert` пачками и категории, загруженные заранее'],
        ['middle', '`explode` ломается на кавычках и запятых, последнее поле уносит перевод строки: нужен `fgetcsv`'],
        ['middle', '`file()` читает всё в память, снят лимит памяти: читать потоком'],
        ['middle', 'Нет проверки прав, типа и размера файла, заголовка'],
        ['middle', 'Прогресс общий, а не по конкретному импорту: два поставщика увидят чужие проценты'],
        ['middle', 'Цена во `float`'],
        ['plus', '`upsert` не вызывает события моделей: поисковый индекс нужно обновить отдельно'],
    ],
    'a' => <<<'MD'
**Ответы на уточняющие вопросы**

- До 200 000 строк, поставщиков 30, иногда загружают одновременно.
- Названия бывают с запятыми и в кавычках, файл — в UTF-8 с BOM.
- Если строка с ошибкой, остальные нужно загрузить, а поставщику показать отчёт.

**Правка бэкенда**

```php
public function store(StoreImportRequest $request): JsonResponse
{
    $import = $request->user()->imports()->create([
        'path' => $request->file('csv')->store('imports', 'local'),
        'status' => 'pending',
    ]);
    ProcessImport::dispatch($import);

    return response()->json(['id' => $import->id], 202);
}

// Внутри задачи ProcessImport
public function handle(): void
{
    $categories = Category::pluck('id', 'name')->all();

    LazyCollection::make(function () {
        $file = fopen(Storage::disk('local')->path($this->import->path), 'r');
        fgetcsv($file, escape: ''); // заголовок
        while (($row = fgetcsv($file, escape: '')) !== false) {
            yield $row;
        }
        fclose($file);
    })->chunk(1000)->each(function (LazyCollection $rows) use (&$categories): void {
        [$valid, $errors] = $this->validateRows($rows, $categories);
        Product::upsert($valid, uniqueBy: ['sku'], update: ['name', 'price', 'category_id']);
        $this->import->errors()->createMany($errors);
        $this->import->increment('processed', $rows->count());
    });

    $this->import->update(['status' => 'done']);
    Cache::forget('catalog:categories');
}
```

`upsert` требует уникального индекса на `sku` и делает импорт повторяемым: если задача упала и началась снова, дублей не будет. Счётчик и ошибки при повторном запуске нужно обнулить.

Задаче нужны `timeout` больше времени обработки и `retry_after` ещё больше. Другой вариант — разрезать файл на части и запустить `Bus::batch`.

**Правка фронтенда**

```js
let timer = null
onUnmounted(() => clearTimeout(timer))

async function upload(event) {
  error.value = null
  try {
    const form = new FormData()
    form.append('csv', event.target.files[0])
    const { data } = await axios.post('/api/imports', form)
    await poll(data.id)
  } catch {
    error.value = 'Не удалось загрузить файл'
  }
}

async function poll(id) {
  importState.value = (await axios.get(`/api/imports/${id}`)).data
  if (!['done', 'failed'].includes(importState.value.status)) {
    timer = setTimeout(() => poll(id).catch(() => { error.value = 'Нет связи с сервером' }), 2000)
  }
}
```

`setTimeout` после ответа лучше `setInterval`: запросы не накапливаются, если сервер отвечает медленно.

**Вопросы на развитие**

- *30 поставщиков загрузили файлы разом?* Отдельная очередь для импорта с ограничением числа воркеров: письма и заказы не ждут.
- *Один поставщик загрузил два файла подряд?* `WithoutOverlapping` по поставщику, иначе старый файл может перезаписать новые цены.
- *Как не показывать полуобновлённый каталог?* Загрузить в промежуточную таблицу и переключить одной транзакцией.
MD,
];
