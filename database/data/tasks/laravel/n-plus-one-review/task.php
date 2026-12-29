<?php

return [
    'title' => 'Код-ревью: список статей',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 20,
    'source' => 'https://laravel.com/docs/13.x/eloquent-relationships#eager-loading',
    'lesson' => 'laravel/02-eloquent#N+1',
    'q' => <<<'MD'
Проведите ревью. Сколько запросов уйдёт в базу для 100 статей?

```php
public function index(Request $request)
{
    $posts = Post::orderBy($request->sort)->get();

    return $posts->map(function ($post) {
        return [
            'title' => $post->title,
            'author' => $post->author->name,
            'comments' => $post->comments->count(),
            'liked' => $post->likes()->where('user_id', auth()->id())->exists(),
        ];
    });
}

public function update(Request $request, Post $post)
{
    $post->update($request->all());
    Mail::to($post->author)->send(new PostUpdated($post));

    return $post;
}
```
MD,
    'hints' => ['Посчитайте запросы внутри `map`.', 'Что пользователь может передать в `sort` и в `update`?', 'Что случится, если почтовый сервер не отвечает?'],
    'rubric' => [
        ['critical', 'N+1: до 301 запроса; `with`, `withCount`, `withExists`'],
        ['critical', 'В `update` нет проверки прав и валидации; `all()` вместо `validated()`'],
        ['critical', '`orderBy` принимает имя столбца от пользователя: нужен белый список'],
        ['middle', 'Нет пагинации'],
        ['middle', 'Письмо отправляется прямо в запросе: нужна очередь'],
        ['middle', 'Модель целиком в ответе: нужен API Resource'],
        ['plus', '`Model::preventLazyLoading()` в разработке, чтобы ловить N+1'],
    ],
    'a' => <<<'MD'
Один запрос за статьями и по три на каждую: автор, комментарии, лайк. Итого 1 + 300 = **301**.

```php
Post::query()
    ->with('author:id,name')
    ->withCount('comments')
    ->withExists(['likes as liked' => fn ($q) => $q->where('user_id', $request->user()?->id)])
    ->latest()
    ->paginate(20);
```

`$post->comments->count()` вдобавок грузит все комментарии в память. Имена столбцов в `orderBy` нельзя передать параметром запроса, документация Laravel прямо предупреждает не брать их из ввода.
MD,
];
