<?php

return [
    'slug' => 'http',
    'name' => 'HTTP, REST, API',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Какие HTTP-методы существуют? Что такое идемпотентность и безопасность методов?',
            'source' => 'https://www.rfc-editor.org/rfc/rfc9110.html',
            'lesson' => 'http/01-http-security#Методы',
            'a' => <<<'MD'
| Метод | Назначение | Безопасный | Идемпотентный |
|---|---|---|---|
| GET | получить | да | да |
| HEAD | заголовки без тела | да | да |
| OPTIONS | доступные методы, CORS preflight | да | да |
| POST | создать / действие | нет | **нет** |
| PUT | заменить ресурс целиком | нет | да |
| PATCH | частично изменить | нет | не обязательно |
| DELETE | удалить | нет | да |

**Безопасный** — не меняет состояние сервера. **Идемпотентный** — повтор запроса даёт тот же результат на сервере, что и один запрос (повторный `DELETE` не удалит больше).

Для неидемпотентного POST (платёж) при ретраях используют **Idempotency-Key**: сервер запоминает ключ и возвращает сохранённый результат вместо повторного выполнения.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Назовите основные коды ответа HTTP.',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status',
            'lesson' => 'http/01-http-security#Коды',
            'a' => <<<'MD'
- **2xx успех:** `200 OK`, `201 Created` (+ `Location`), `202 Accepted` (принято в обработку), `204 No Content`.
- **3xx перенаправления:** `301` постоянный, `302` временный, `304 Not Modified` (кеш), `307/308` с сохранением метода.
- **4xx ошибка клиента:** `400 Bad Request`, `401 Unauthorized` (не аутентифицирован), `403 Forbidden` (нет прав), `404 Not Found`, `405 Method Not Allowed`, `409 Conflict`, `419` (Laravel: истёк CSRF-токен), `422 Unprocessable Content` (валидация), `429 Too Many Requests`.
- **5xx ошибка сервера:** `500 Internal Server Error`, `502 Bad Gateway` (FPM упал/недоступен), `503 Service Unavailable` (maintenance), `504 Gateway Timeout`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое REST? Какие у него принципы?',
            'source' => 'https://ics.uci.edu/~fielding/pubs/dissertation/rest_arch_style.htm',
            'lesson' => 'http/02-protocols#REST',
            'a' => <<<'MD'
REST — архитектурный стиль (Рой Филдинг), не протокол. Ограничения:

1. **Клиент-сервер** — разделение ответственности.
2. **Stateless** — каждый запрос содержит всё нужное, сервер не хранит состояние сессии клиента.
3. **Кешируемость** — ответы помечаются как кешируемые или нет.
4. **Единообразный интерфейс** — ресурсы идентифицируются URI, манипуляция через представления, самоописываемые сообщения, HATEOAS.
5. **Многослойность** — клиент не знает, общается ли он с сервером напрямую или через прокси/балансировщик.
6. Code on demand (опционально).

Практика REST API: ресурсы — существительные во множественном числе (`/users/5/orders`), действие задаётся методом, правильные статус-коды, версионирование (`/api/v1`), фильтрация и пагинация через query-параметры, единый формат ошибок.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем REST отличается от GraphQL и gRPC?',
            'source' => 'https://grpc.io/docs/what-is-grpc/introduction/',
            'lesson' => 'http/02-protocols#REST, GraphQL, gRPC',
            'a' => <<<'MD'
- **REST** — много эндпоинтов-ресурсов, простое HTTP-кеширование, понятен всем. Минусы: over-fetching/under-fetching, много запросов для сложных экранов.
- **GraphQL** — один эндпоинт, клиент сам описывает нужные поля, строгая схема и типы. Минусы: сложнее кеширование, риск тяжёлых запросов (нужны лимиты глубины/сложности), N+1 на сервере (решают DataLoader). В Laravel — Lighthouse.
- **gRPC** — бинарный протокол на HTTP/2 + Protocol Buffers, контракт в `.proto`, генерация клиентов, стриминг. Очень быстрый, хорош для **межсервисного** взаимодействия, неудобен из браузера напрямую.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое CORS и как он работает?',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/CORS',
            'lesson' => 'http/02-protocols#CORS',
            'a' => <<<'MD'
CORS (Cross-Origin Resource Sharing) — механизм, позволяющий странице с одного origin (схема + домен + порт) делать запросы к другому origin. По умолчанию действует Same-Origin Policy: скрипт **не может прочитать ответ** чужого origin (сам простой запрос при этом уходит на сервер).

- **Простые запросы** (GET/POST с простыми заголовками) уходят сразу, браузер проверяет `Access-Control-Allow-Origin` в ответе.
- **Сложные** (PUT/DELETE, JSON, `Authorization`) — сначала **preflight** `OPTIONS`, сервер отвечает разрешёнными `Access-Control-Allow-Methods`, `-Headers`, `-Origin`, `-Max-Age`.
- Для cookie нужен `Access-Control-Allow-Credentials: true` и конкретный origin, не `*`.

Частая ошибка — говорить «CORS защищает». Защищает **Same-Origin Policy**, а CORS её **ослабляет** для разрешённых origin. Сервер он не защищает: curl и Postman эти правила игнорируют, поэтому авторизация нужна всегда. В Laravel настраивается в `config/cors.php` (middleware `HandleCors`).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает аутентификация с JWT? Плюсы и минусы.',
            'source' => 'https://www.rfc-editor.org/rfc/rfc7519.html',
            'lesson' => 'http/01-http-security#Вход: сессия или токен',
            'a' => <<<'MD'
JWT — токен из трёх частей `header.payload.signature` (base64url). Сервер подписывает payload (`sub`, `exp`, роли) секретом (HS256) или приватным ключом (RS256), клиент отправляет токен в `Authorization: Bearer ...`. Сервер проверяет подпись без обращения к БД.

**Плюсы:** stateless, удобно для микросервисов (проверить подпись может любой сервис с публичным ключом).

**Минусы:**
- **нельзя отозвать** до истечения срока без чёрного списка (что убивает stateless);
- payload только закодирован, **не зашифрован** — не класть секреты;
- большой размер.

Практика: короткий access-токен (5–15 мин) + refresh-токен (хранится на сервере, ротация при использовании). Хранить в браузере лучше в httpOnly cookie, а не в localStorage (его прочитает любой XSS); но cookie браузер отправляет сам, поэтому тогда нужна защита от CSRF (`SameSite`, токен). Для своего SPA в Laravel обычно проще Sanctum с cookie-сессией.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что происходит, когда вы вводите URL в браузере?',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/Performance/Guides/How_browsers_work',
            'lesson' => 'http/02-protocols#Что происходит, когда вы ввели адрес',
            'a' => <<<'MD'
1. Браузер парсит URL, проверяет HSTS и свой кеш.
2. **DNS-резолв**: кеш браузера → ОС → резолвер провайдера → корневые серверы → TLD → авторитативный сервер. Получаем IP.
3. **TCP-соединение** (3-way handshake: SYN, SYN-ACK, ACK); для HTTP/3 — QUIC поверх UDP.
4. **TLS-рукопожатие**: согласование шифров, проверка сертификата, обмен ключами.
5. Отправка **HTTP-запроса** (метод, путь, заголовки, cookies).
6. На сервере: балансировщик → nginx → PHP-FPM → Laravel → БД/кеш → ответ.
7. Браузер получает ответ, парсит HTML, строит DOM и CSSOM, загружает CSS/JS/картинки (дополнительные запросы), выполняет JS, строит render tree, layout, paint.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает HTTP-кеширование?',
            'source' => 'https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Caching',
            'lesson' => 'http/01-http-security#Кеш',
            'a' => <<<'MD'
**Заголовки ответа:**
- `Cache-Control: max-age=3600, public` — сколько можно использовать без запроса к серверу. `private` — только браузер, не CDN. `no-cache` — хранить, но каждый раз проверять. `no-store` — не хранить вообще. `immutable` — для файлов с хешем в имени.
- `ETag` — хеш версии ресурса. Клиент шлёт `If-None-Match`, сервер отвечает `304 Not Modified` без тела.
- `Last-Modified` / `If-Modified-Since` — то же по дате.
- `Vary` — от каких заголовков зависит ответ (`Accept-Encoding`, `Accept-Language`).

Статику с хешем в имени (Vite делает `app-3f9a2c.js`) кешируют навсегда, HTML — коротко или с ревалидацией. В Laravel есть middleware `cache.headers`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем HTTP/1.1 отличается от HTTP/2 и HTTP/3?',
            'source' => 'https://www.rfc-editor.org/rfc/rfc9114.html',
            'lesson' => 'http/02-protocols#HTTP/1.1, HTTP/2, HTTP/3',
            'a' => <<<'MD'
- **HTTP/1.1** — текстовый, keep-alive, но запросы в одном соединении идут последовательно (head-of-line blocking); браузеры открывают 6 соединений на домен.
- **HTTP/2** — бинарный, **мультиплексирование** (много параллельных потоков в одном TCP-соединении), сжатие заголовков HPACK, приоритеты. Но head-of-line blocking остаётся на уровне TCP при потере пакетов.
- **HTTP/3** — работает поверх **QUIC (UDP)**: независимые потоки без блокировки на уровне транспорта, более быстрое установление соединения (0-RTT/1-RTT), миграция соединения при смене сети.

Из-за HTTP/2 устарели некоторые оптимизации: склейка файлов и доменный шардинг уже не так нужны.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое WebSocket? Какие альтернативы для real-time?',
            'source' => 'https://www.rfc-editor.org/rfc/rfc6455.html',
            'lesson' => 'http/02-protocols#Обновления в реальном времени',
            'a' => <<<'MD'
**WebSocket** — постоянное двунаправленное соединение поверх TCP, начинается с HTTP Upgrade. Подходит для чатов, уведомлений, совместного редактирования.

Альтернативы:
- **Short polling** — запрос каждые N секунд, просто, но расточительно.
- **Long polling** — сервер держит запрос, пока не появятся данные.
- **SSE (Server-Sent Events)** — односторонний поток от сервера по HTTP, автоматический реконнект, проще WebSocket. Хорош для стриминга ответов и уведомлений.

В Laravel: **Broadcasting** (события `ShouldBroadcast`, каналы public/private/presence с авторизацией в `routes/channels.php`), сервер **Reverb** (или Pusher, Ably), клиент **Laravel Echo**.
MD,
        ],
    ],
];
