<?php

return [
    'title' => 'Небольшой REST API на net/http',
    'level' => 'middle',
    'minutes' => 45,
    'source' => 'https://go.dev/blog/routing-enhancements',
    'lesson' => 'go/07-http-db#Сервер',
    'q' => <<<'MD'
Без фреймворков напишите `NewHandler() http.Handler` для заметок в памяти:

- `POST /notes` с телом `{"text": "..."}` → `201` и `{"id": 1, "text": "..."}`; пустой текст или битый JSON → `400` и `{"error": "..."}`;
- `GET /notes/{id}` → `200` и заметка; нет такой → `404`; `id` не число → `400`;
- тело запроса больше 1 МБ не принимается;
- обработчик безопасен для параллельных запросов.
MD,
    'hints' => ['С Go 1.22 работает `mux.HandleFunc("GET /notes/{id}", ...)` и `r.PathValue("id")`.', '`http.MaxBytesReader` ограничивает тело.', 'Заголовки ставят **до** `WriteHeader`.'],
    'rubric' => [
        ['critical', 'Общее состояние защищено мьютексом'],
        ['critical', 'Верные статусы и `Content-Type: application/json`'],
        ['critical', 'После ответа с ошибкой есть `return`'],
        ['middle', 'Ограничен размер тела'],
        ['middle', 'Запись JSON вынесена в общую функцию'],
        ['plus', 'Говорит про таймауты `http.Server` и graceful shutdown'],
    ],
    'a' => 'Каждый запрос обслуживается своей горутиной, поэтому map без мьютекса даст `concurrent map writes`. Частая ошибка новичка — забыть `return` после отправки ошибки: обработчик продолжит работу и допишет второй ответ.',
];
