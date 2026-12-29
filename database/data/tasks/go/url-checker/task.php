<?php

return [
    'title' => 'Проверка списка URL с ограничением',
    'level' => 'middle',
    'minutes' => 35,
    'source' => 'https://pkg.go.dev/net/http#Client',
    'lesson' => 'go/05-goroutines#Канал',
    'origin' => ['Хабр: пул задач МТС для собеседований по Go', 'https://habr.com/ru/companies/ru_mts/articles/909158/'],
    'q' => <<<'MD'
Напишите функцию, которая проверяет доступность сайтов:

```go
type Result struct {
	URL    string
	Status int
	Err    error
}

func Check(ctx context.Context, client *http.Client, urls []string, limit int) []Result
```

- Одновременно не больше `limit` запросов.
- Результаты — в порядке `urls`.
- Ошибка одного адреса не мешает остальным.
- Соединения не утекают, запросы отменяются вместе с `ctx`.
MD,
    'hints' => ['Семафор — буферизованный канал `make(chan struct{}, limit)`.', 'Каждая горутина пишет только в свой элемент `results[i]`: мьютекс не нужен.', 'Что нужно сделать с `resp.Body`?'],
    'rubric' => [
        ['critical', 'Число одновременных запросов ограничено'],
        ['critical', 'Закрывает `resp.Body`'],
        ['critical', 'Использует `NewRequestWithContext`'],
        ['middle', 'Объясняет, почему запись в разные элементы среза — не гонка'],
        ['middle', 'Говорит про таймаут клиента: у `http.DefaultClient` его нет'],
        ['plus', 'Сравнивает семафор и пул воркеров для миллиона адресов'],
    ],
    'a' => 'Семафор захватывается **до** запуска горутины: так не создаётся сразу миллион горутин. Разные элементы среза — разные участки памяти, поэтому гонки нет; `append` из горутин был бы гонкой.',
];
