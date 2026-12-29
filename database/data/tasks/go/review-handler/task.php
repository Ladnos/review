<?php

return [
    'title' => 'Код-ревью: HTTP-обработчик на Go',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 25,
    'source' => 'https://go.dev/doc/effective_go',
    'lesson' => 'go/07-http-db#Сервер',
    'q' => <<<'MD'
Найдите проблемы и скажите, какая самая опасная.

```go
var cache = map[string]string{}

func handler(w http.ResponseWriter, r *http.Request) {
	id := r.URL.Query().Get("id")
	if v, ok := cache[id]; ok {
		fmt.Fprint(w, v)
	}

	rows, err := db.Query("SELECT name FROM users WHERE id = " + id)
	if err != nil {
		http.Error(w, err.Error(), 500)
	}
	var name string
	for rows.Next() {
		rows.Scan(&name)
	}

	resp, _ := http.Get("https://api.example.com/score/" + id)
	body, _ := io.ReadAll(resp.Body)

	cache[id] = name + string(body)
	go audit(r.Context(), id)
	fmt.Fprint(w, cache[id])
}
```
MD,
    'hints' => ['Каждый запрос обслуживает своя горутина.', 'После каких строк не хватает `return`?', 'Что станет с `r.Context()`, когда обработчик закончится?'],
    'rubric' => [
        ['critical', 'SQL-инъекция'],
        ['critical', 'Одновременная запись в map роняет весь процесс'],
        ['critical', 'Нет `return` после ошибки и после ответа из кеша; `rows` будет `nil`'],
        ['critical', 'Игнорируется ошибка `http.Get`: `resp` будет `nil`, паника'],
        ['middle', 'Не закрыты `rows` и `resp.Body`: утекают соединения'],
        ['middle', 'Нет таймаута у HTTP-запроса и контекста у запроса в БД'],
        ['middle', '`r.Context()` отменяется после ответа: аудит может не выполниться'],
        ['middle', 'Текст внутренней ошибки уходит пользователю'],
        ['plus', 'Кеш без ограничения размера и срока жизни'],
        ['plus', '`QueryRowContext` вместо цикла, проверка `rows.Err()`'],
    ],
    'a' => <<<'MD'
Одновременная запись в map даёт `fatal error: concurrent map writes`. Это **не паника**: `recover` её не поймает, упадёт весь сервер. Обычную панику в обработчике `net/http` перехватывает сам, и страдает один запрос.

Для аудита после ответа используют `context.WithoutCancel(r.Context())` (Go 1.21) с собственным таймаутом.
MD,
];
