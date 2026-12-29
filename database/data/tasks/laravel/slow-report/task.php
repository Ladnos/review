<?php

return [
    'title' => 'Отчёт открывается 40 секунд',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://laravel.com/docs/13.x/eloquent#chunking-results',
    'lesson' => 'laravel/05-performance#База',
    'q' => <<<'MD'
Директор открывает отчёт по продажам: 40 секунд, иногда `Allowed memory size exhausted`. В `orders` 3 млн строк, в `order_items` — 12 млн.

```php
public function sales(Request $request)
{
    $orders = Order::whereYear('created_at', $request->year)->get();

    $report = [];
    foreach ($orders as $order) {
        foreach ($order->items as $item) {
            $report[$item->product->category->name] ??= 0;
            $report[$item->product->category->name] += $item->price * $item->quantity;
        }
    }
    arsort($report);

    return view('reports.sales', compact('report'));
}
```

Расскажите, что происходит, перепишите и объясните, что делать, если и новый вариант окажется медленным.
MD,
    'hints' => ['Сколько запросов выполнит этот код?', 'Использует ли `whereYear` индекс по `created_at`?', 'Кто должен складывать суммы: PHP или база?'],
    'rubric' => [
        ['critical', 'Группировка в базе одним запросом'],
        ['critical', 'Видит N+1 на трёх уровнях и загрузку года в память'],
        ['critical', 'Диапазон дат вместо `whereYear`, чтобы работал индекс'],
        ['middle', 'Проверяет план через `EXPLAIN`'],
        ['middle', 'Дальше: сводная таблица по дням или кеш, а не индекс наугад'],
        ['plus', 'Тяжёлую выгрузку переносит в очередь; часовой пояс границ года'],
    ],
    'a' => <<<'MD'
Год заказов целиком загружается в память, потом на каждый заказ запрос за позициями, на каждую позицию — за товаром и категорией. Это миллионы запросов.

```php
$from = CarbonImmutable::create($request->integer('year'));

$report = DB::table('order_items as i')
    ->join('orders as o', 'o.id', '=', 'i.order_id')
    ->join('products as p', 'p.id', '=', 'i.product_id')
    ->join('categories as c', 'c.id', '=', 'p.category_id')
    ->where('o.created_at', '>=', $from)
    ->where('o.created_at', '<', $from->addYear())
    ->groupBy('c.id', 'c.name')
    ->orderByDesc('revenue')
    ->selectRaw('c.name, SUM(i.price * i.quantity) AS revenue')
    ->get();
```

`whereYear` применяет функцию к колонке, и обычный индекс по `created_at` не помогает. Диапазон — помогает.

Если за год читается большая часть таблицы, индекс не спасёт: прочитать нужно почти всё. Тогда считают заранее: таблица `daily_sales(day, category_id, revenue)`, которую обновляет ночная задача. Прошлые дни не меняются, поэтому отчёт станет мгновенным.
MD,
];
