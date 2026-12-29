<?php

return [
    'title' => 'Кейс «Каталог»: фильтры, кеш и персональные цены',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://laravel.com/docs/13.x/cache',
    'lesson' => 'bug-hunt/02-traps#Разные данные под одним ключом',
    'origin' => ['По формату твоего прошлого собеса', ''],
    'q' => <<<'MD'
Каталог с фильтрами. У оптовых клиентов свои цены. После релиза розничный покупатель прислал скриншот: он видит оптовые цены.

```php
class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $products = Cache::remember('catalog_page_' . $request->page, 3600, function () use ($request) {
            $query = Product::query()->where('active', 1);

            if ($request->search) {
                $query->where('name', 'like', "%{$request->search}%")
                    ->orWhere('sku', $request->search);
            }

            if ($request->sort) {
                $query->orderByRaw($request->sort);
            }

            return $query->paginate($request->per_page ?? 20)
                ->through(fn ($product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->priceFor(auth()->user()),
                    'brand' => $product->brand->name,
                    'in_stock' => $product->stocks->sum('qty') > 0,
                ]);
        });

        return $products;
    }
}
```

```vue
<script setup>
import { reactive, ref, watch } from 'vue'
import axios from 'axios'

const filters = reactive({ search: '', sort: 'price asc', page: 1 })
const products = ref([])
const total = ref(0)

watch(filters, async () => {
  const res = await axios.get('/api/catalog?search=' + filters.search + '&sort=' + filters.sort + '&page=' + filters.page)
  products.value = res.data.data
  total.value = res.data.total
}, { immediate: true })
</script>

<template>
  <input v-model="filters.search">
  <div v-for="p in products" :key="p.name">{{ p.name }} — {{ p.price.toFixed(2) }}</div>
  <button @click="filters.page++">Дальше</button>
</template>
```

**Как проходить**

1. *3 минуты.* Задайте уточняющие вопросы. Ответы есть у интервьюера.
2. *7 минут.* Назовите вслух проблемы в обоих файлах, начиная с самых опасных.
3. *13 минут.* Исправьте бэкенд, потом фронтенд. Точный синтаксис не важен, важна логика.
4. *7 минут.* Ответьте на вопросы про нагрузку и сбои.
MD,
    'hints' => [
        'От чего зависит ответ и что из этого есть в ключе кеша?',
        'Что даст `sort=(select password from users limit 1)`?',
        'Выключенный товар нашли по артикулу. Почему?',
        'Посчитайте запросы к базе для страницы из 20 товаров.',
        'Пользователь был на странице 7 и ввёл новый поиск. Что он увидит?',
        'Печатают «чайник». Сколько запросов уйдёт и какой ответ придёт последним?',
    ],
    'rubric' => [
        ['critical', 'В ключе кеша нет ни пользователя, ни поиска, ни сортировки: оптовая цена достаётся всем, фильтры «не работают»'],
        ['critical', 'SQL-инъекция в `orderByRaw`: нужен белый список'],
        ['critical', '`orWhere` без скобок показывает выключенные товары'],
        ['critical', 'Гонка ответов при быстром вводе и нет отмены запроса'],
        ['middle', 'N+1: бренд, остатки и, возможно, цена'],
        ['middle', '`per_page` без верхней границы: `per_page=300000` положит сервер'],
        ['middle', 'Нет задержки ввода; страница не сбрасывается при новом поиске; параметры не кодируются'],
        ['middle', 'Нет состояний загрузки, ошибки и пустого списка; «Дальше» работает и на последней странице'],
        ['middle', '`key` по названию: названия повторяются'],
        ['middle', '`LIKE` с ведущим `%` не использует обычный индекс: полнотекстовый поиск или `pg_trgm`'],
        ['plus', 'Кешировать общее отдельно от персонального'],
    ],
    'a' => <<<'MD'
**Ответы на уточняющие вопросы**

- 300 000 товаров, 200 запросов в секунду на каталог.
- Оптовых клиентов 50, у каждого своя скидка.
- Остаток может отставать на минуту, цена должна быть точной.

**Правка бэкенда**

```php
private const array SORTS = ['price' => ['price', 'asc'], '-price' => ['price', 'desc'], 'name' => ['name', 'asc']];

public function index(CatalogRequest $request, PriceList $prices): AnonymousResourceCollection
{
    [$column, $direction] = self::SORTS[$request->validated('sort', 'name')];

    $products = Product::query()
        ->where('active', true)
        ->when($request->validated('search'), fn (Builder $query, string $search) => $query
            ->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', $search)))
        ->with('brand:id,name')
        ->withSum('stocks', 'qty')
        ->orderBy($column, $direction)
        ->orderBy('id')
        ->paginate($request->integer('per_page', 20));

    // Персональные цены — одним запросом на всю страницу и мимо общего кеша.
    $prices->loadFor($request->user(), $products->pluck('id'));

    return ProductResource::collection($products);
}
```

В `CatalogRequest`: `'sort' => [Rule::in(['price', '-price', 'name'])]`, `'per_page' => ['integer', 'between:1,100']`. Второй `orderBy('id')` нужен, чтобы товары с одинаковой ценой не прыгали между страницами.

Кеш возвращайте в последнюю очередь, когда измерили. Тогда в ключ входят **все** параметры, а цены подставляются после кеша.

**Правка фронтенда**

```js
const page = ref(1)
const search = ref('')
const query = refDebounced(search, 300) // VueUse

watch(query, () => { page.value = 1 })

watch([query, page], async (_new, _old, onCleanup) => {
  const controller = new AbortController()
  onCleanup(() => controller.abort())
  isLoading.value = true
  error.value = null
  try {
    const { data } = await axios.get('/api/catalog', {
      params: { search: query.value || undefined, page: page.value },
      signal: controller.signal,
    })
    products.value = data.data
    lastPage.value = data.meta.last_page
  } catch (e) {
    if (!axios.isCancel(e)) error.value = 'Не удалось загрузить каталог'
  } finally {
    if (!controller.signal.aborted) isLoading.value = false
  }
}, { immediate: true })
```

**Вопросы на развитие**

- *Кеш истёк, и 200 запросов одновременно пошли в базу?* Это cache stampede: `Cache::flexible` или блокировка.
- *Страница 10 000?* `OFFSET` читает всё пропущенное. Помогает курсор или запрет на глубокие страницы.
- *Поиск с опечатками и морфологией?* Отдельный поисковый движок: Meilisearch, Elasticsearch. Источником правды остаётся база.
MD,
];
