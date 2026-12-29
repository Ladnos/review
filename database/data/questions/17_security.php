<?php

return [
    'slug' => 'security',
    'name' => 'Безопасность',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Что такое SQL-инъекция и как Laravel от неё защищает?',
            'source' => 'https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html',
            'lesson' => 'security/01-attacks#SQL-инъекция',
            'a' => <<<'MD'
SQL-инъекция — внедрение SQL через пользовательский ввод:

```php
DB::select("SELECT * FROM users WHERE email = '$email'"); // ' OR 1=1 --
```

Защита — **подготовленные выражения (prepared statements)** с привязкой параметров: данные передаются отдельно от SQL и никогда не интерпретируются как код. Eloquent и Query Builder делают это автоматически.

Где можно ошибиться в Laravel:
- `DB::raw()`, `whereRaw()`, `selectRaw()`, `orderByRaw()` с конкатенацией — используйте биндинги: `whereRaw('price > ?', [$price])`;
- имена колонок и направление сортировки из запроса (`orderBy($request->sort)`) **не экранируются** биндингами — нужен белый список.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое XSS и как защититься?',
            'source' => 'https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html',
            'lesson' => 'security/01-attacks#XSS',
            'a' => <<<'MD'
XSS (Cross-Site Scripting) — внедрение вредоносного JS на страницу, который выполнится в браузере других пользователей (кража сессии, действия от их имени).

Виды: **stored** (сохранён в БД, например в комментарии), **reflected** (из параметра URL), **DOM-based** (на клиенте).

Защита:
- **экранирование вывода**: Blade `{{ $var }}` экранирует через `htmlspecialchars`; `{!! $var !!}` — нет, только для доверенного HTML;
- Vue экранирует `{{ }}` автоматически; `v-html` опасен;
- очистка HTML от пользователя (HTML Purifier) если нужен rich text;
- **Content-Security-Policy** заголовок;
- cookie сессии с флагом `HttpOnly` (JS не прочитает).
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое CSRF и как работает защита в Laravel?',
            'source' => 'https://laravel.com/docs/13.x/csrf',
            'lesson' => 'security/01-attacks#CSRF',
            'a' => <<<'MD'
CSRF (Cross-Site Request Forgery) — злоумышленный сайт заставляет браузер жертвы отправить запрос на ваш сайт, и браузер автоматически прикрепляет cookie сессии.

Защита в Laravel:
- для каждой сессии генерируется **CSRF-токен**;
- формы содержат `@csrf` (скрытое поле `_token`), AJAX шлёт заголовок `X-CSRF-TOKEN` или `X-XSRF-TOKEN` (из cookie `XSRF-TOKEN`, axios делает это автоматически);
- middleware группы `web` проверяет все `POST/PUT/PATCH/DELETE`. В Laravel 13 это `PreventRequestForgery`: сначала он смотрит заголовок браузера `Sec-Fetch-Site` (запрос со своего же origin пропускается), а если проверить так нельзя — сверяет токен. В Laravel 12 и раньше проверялся только токен. Ошибка — `419`.

Дополнительно: cookie с `SameSite=Lax` (дефолт в Laravel) блокирует отправку cookie в кросс-сайтовых POST. API на bearer-токенах CSRF не подвержены, потому что токен не прикрепляется браузером автоматически.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как правильно хранить пароли?',
            'source' => 'https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html',
            'lesson' => 'security/01-attacks#Пароли',
            'a' => <<<'MD'
Никогда не хранить в открытом виде и не использовать быстрые хеши (`md5`, `sha1`, `sha256`): их легко перебрать на GPU.

Нужны **медленные адаптивные хеш-функции с солью**: **bcrypt** (дефолт в Laravel), **Argon2id** (рекомендуется OWASP). Соль генерируется автоматически и хранится внутри хеша.

```php
$hash = Hash::make($password);           // password_hash()
Hash::check($input, $hash);              // password_verify()
Hash::needsRehash($hash);                // при смене cost
```

Или cast `'password' => 'hashed'` в модели. Дополнительно: rate limiting на логин, проверка паролей на утечки (`Password::uncompromised()`), 2FA.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Назовите основные уязвимости из OWASP Top 10.',
            'source' => 'https://top10.owasp.org/2025/0x00_2025-Introduction/',
            'lesson' => 'security/01-attacks#OWASP Top 10',
            'a' => <<<'MD'
Актуальная редакция — **OWASP Top 10:2025** (предыдущая была в 2021 году):

1. **Broken Access Control** — доступ к чужим данным (IDOR: `/orders/123` без проверки владельца). Решение: policies, scoped queries. Сюда же теперь входит **SSRF** — сервер ходит по URL от пользователя (к `169.254.169.254` или внутренним сервисам).
2. **Security Misconfiguration** — `APP_DEBUG=true` на проде, открытый `.env`, дефолтные пароли.
3. **Software Supply Chain Failures** — уязвимые или подменённые зависимости и сборка (`composer audit`, `npm audit`, lock-файлы).
4. **Cryptographic Failures** — данные без шифрования, слабые алгоритмы.
5. **Injection** — SQL, команды ОС, а также XSS.
6. **Insecure Design** — уязвимость в самой логике.
7. **Authentication Failures** — нет защиты от брутфорса, слабые сессии.
8. **Software or Data Integrity Failures** — небезопасная десериализация (`unserialize` пользовательских данных!), непроверенные обновления.
9. **Security Logging and Alerting Failures** — атаку никто не заметит.
10. **Mishandling of Exceptional Conditions** — новая категория: ошибки обрабатываются так, что система «открывается» (например, проверка прав упала, и запрос пропустили).

Что изменилось с 2021 года: SSRF влился в первый пункт, «уязвимые компоненты» расширили до всей цепочки поставок, добавили обработку исключительных ситуаций.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как безопасно реализовать загрузку файлов?',
            'source' => 'https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html',
            'lesson' => 'security/01-attacks#Загрузка файлов',
            'a' => <<<'MD'
- Валидировать **тип по содержимому**, а не по расширению: `'file' => 'required|file|mimes:jpg,png,pdf|max:5120'` (Laravel определяет MIME по содержимому). `mimes` не сверяет расширение в имени файла, поэтому рядом ставят правило `extensions:jpg,png,pdf`.
- **Не доверять имени файла**: генерировать своё (`$file->store('avatars')` создаёт случайное имя).
- Хранить **вне публичной директории** или в S3, отдавать через контроллер с проверкой прав или временные подписанные URL (`Storage::temporaryUrl`).
- Запретить выполнение PHP в директории загрузок на уровне nginx.
- Ограничить размер (`upload_max_filesize`, `post_max_size`, правило `max`).
- Для изображений — пересохранять/ресайзить (удаляет вредоносные метаданные), для SVG осторожно — он может содержать JS.
- Большие файлы — загрузка напрямую в S3 по presigned URL.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Rate Limiting и как его настроить в Laravel?',
            'source' => 'https://laravel.com/docs/13.x/routing#rate-limiting',
            'lesson' => 'security/01-attacks#Ограничение частоты',
            'a' => <<<'MD'
Ограничение количества запросов от клиента за период — защита от брутфорса, спама и перегрузки.

```php
// AppServiceProvider::boot()
RateLimiter::for('api', fn (Request $r) =>
    Limit::perMinute(60)->by($r->user()?->id ?: $r->ip())
);
RateLimiter::for('login', fn (Request $r) => [
    Limit::perMinute(5)->by($r->input('email').$r->ip()),
]);

Route::middleware('throttle:api')->group(...);
```

При превышении — `429` с заголовками `Retry-After`, `X-RateLimit-Remaining`. Счётчики хранятся в кеше, поэтому при нескольких серверах нужен общий кеш (Redis). Вручную: `RateLimiter::attempt($key, 5, fn () => ...)`. Алгоритмы: fixed window, sliding window, token bucket, leaky bucket.
MD,
        ],
    ],
];
