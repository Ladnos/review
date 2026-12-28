# Eloquent: связи, N+1, транзакции

## N+1

```php
$posts = Post::all();
foreach ($posts as $post) {
    echo $post->author->name; // запрос на каждую статью
}
```

Сто статей — сто один запрос. Исправление: `Post::with('author')->get()` — два запроса.

- Нужны только числа: `withCount('comments')`, `withSum('orders', 'amount')`.
- Нужен факт наличия: `withExists('likes')`.
- `$post->comments()->count()` считает в базе, `$post->comments->count()` грузит все комментарии.

Чтобы ловить проблему при разработке: `Model::preventLazyLoading(! app()->isProduction())`.

## Много данных

| Метод | Как работает | Когда |
|---|---|---|
| `get()` | всё в память | сотни строк |
| `chunkById(1000)` | пачки по id | обработка с изменением данных |
| `lazyById()` | то же, но как поток | обычный выбор |
| `cursor()` | один запрос, модели по одной | чтение без связей |

`chunk()` с изменением поля из условия **пропустит** строки: после обновления страница сдвинется. Нужен `chunkById`.

## Массовые операции

`Post::where(...)->update([...])` — один SQL-запрос, но события модели (`saved`, `updated`) **не сработают**, как и observer. То же с `insert` и `upsert`.

`upsert` требует уникального индекса по ключевым столбцам.

## Транзакции

```php
DB::transaction(function () use ($slot, $user): void {
    $locked = Slot::lockForUpdate()->findOrFail($slot->id);
    if ($locked->bookings()->count() >= $locked->capacity) {
        throw new SlotIsFull;
    }
    $locked->bookings()->create(['user_id' => $user->id]);
}, attempts: 3);
```

- Исключение внутри откатывает всё.
- `attempts` повторяет при deadlock.
- `lockForUpdate` вне транзакции почти бесполезен: блокировка сразу снимется.
- Задачи и письма отправляйте **после** фиксации: `afterCommit()`.

## Массовое присваивание

`$request->all()` в `create` позволит прислать `is_admin=1`. Используйте `$request->validated()` и `$fillable`.

## Проверь себя

1. Сколько запросов сделает `Post::with('comments.author')->get()`? (Три.)
2. Почему observer не сбросил кеш после `update` через построитель запросов?
3. Когда вы откажетесь от Eloquent в пользу `DB::table`?

## Источники

- [Связи](https://laravel.com/docs/13.x/eloquent-relationships)
- [Обработка пачками](https://laravel.com/docs/13.x/eloquent#chunking-results)
- [Транзакции](https://laravel.com/docs/13.x/database#database-transactions)
