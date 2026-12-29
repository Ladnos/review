<?php

return [
    'slug' => 'go-web',
    'name' => 'Веб на Go: Gin, Echo, chi, Fiber',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Нужен ли в Go веб-фреймворк? Как выбрать между net/http, chi, Gin, Echo и Fiber?',
            'source' => 'https://blog.jetbrains.com/go/2026/11/10/state-of-golang-2026/',
            'lesson' => 'go-web/01-routers#Что выбрать',
            'a' => <<<'MD'
Не всегда. С Go 1.22 стандартный `ServeMux` понимает метод и параметры: `mux.HandleFunc("GET /tasks/{id}", h)`.

- **net/http** — небольшой сервис, минимум зависимостей.
- **chi** — тот же `http.Handler`, но с группами маршрутов и готовыми middleware.
- **Gin** — самый популярный фреймворк: привязка и проверка JSON, много примеров.
- **Echo** — похож на Gin, но обработчик возвращает ошибку.
- **Fiber** — построен на fasthttp, стиль Express. С `net/http` напрямую не совместим.

В опросе JetBrains 2026 года Gin назвали 48%, `net/http` — 46%, chi — 15%, Echo и Fiber — по 13%.

**Хороший ответ:** «начну с net/http или chi; Gin возьму, если его знает команда. Бизнес-логика от выбора не зависит, она в отдельных пакетах».
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Middleware в Gin ответил 401, но обработчик всё равно выполнился. Почему?',
            'source' => 'https://gin-gonic.com/en/docs/',
            'lesson' => 'go-web/01-routers#Gin',
            'a' => <<<'MD'
`return` завершает только саму функцию middleware. Цепочкой управляет Gin: после возврата он вызовет следующий обработчик. Остановить её нужно явно:

```go
if !authorized {
	c.AbortWithStatusJSON(http.StatusUnauthorized, gin.H{"error": "нужен токен"})
	return
}
c.Next()
```

`Abort` запрещает следующие обработчики, но не прерывает текущую функцию, поэтому `return` тоже нужен.

`c.Next()` вызывает остаток цепочки прямо сейчас. Код после него выполнится, когда ответ уже сформирован: так замеряют время.

Это опасная ошибка: клиент видит `401`, а удаление на сервере произошло. Тест должен проверять не только код, но и то, что данные не изменились.

В `net/http` и chi наоборот: не вызвали `next.ServeHTTP` — цепочка остановилась.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Можно ли использовать *gin.Context в горутине?',
            'source' => 'https://pkg.go.dev/github.com/gin-gonic/gin#Context.Copy',
            'lesson' => 'go-web/01-routers#Gin',
            'a' => <<<'MD'
Сам контекст — нельзя. Gin хранит контексты в `sync.Pool`: после ответа объект достанется другому запросу, и горутина прочитает чужие данные.

```go
copied := c.Copy()
go func() {
	audit(copied.ClientIP())
}()
```

**Вторая проблема** — контекст запроса. `c.Request.Context()` отменяется, когда обработчик завершился, и запрос к базе в горутине оборвётся. Нужен свой:

```go
ctx, cancel := context.WithTimeout(context.WithoutCancel(c.Request.Context()), 5*time.Second)
```

**Третья** — надёжность: при перезапуске сервиса горутина пропадёт. Важную работу отправляют в очередь.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем опасен Fiber для тех, кто привык к net/http?',
            'source' => 'https://docs.gofiber.io/#zero-allocation',
            'lesson' => 'go-web/01-routers#Fiber',
            'a' => <<<'MD'
Fiber построен на **fasthttp**, который повторно использует память между запросами.

Поэтому `c.Params()`, `c.Query()`, `c.Body()` действительны **только внутри обработчика**. Сохранили строку в map или передали в горутину — позже там окажутся данные другого запроса.

```go
cache[strings.Clone(c.Params("id"))] = task
```

Либо настройка `Immutable: true`, но она отнимает часть скорости.

**Ещё отличия:**

- middleware и инструменты для `net/http` нужно подключать через адаптер;
- HTTP/2 в fasthttp нет, обычно его берёт на себя nginx;
- для тестов есть `app.Test(req)` вместо `httptest.NewRecorder`.

Выбирают Fiber, когда замеры показали, что узкое место — обработка HTTP. В обычном сервисе время уходит на базу.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как в Echo устроена обработка ошибок и чем это лучше, чем в Gin?',
            'source' => 'https://echo.labstack.com/docs/error-handling',
            'lesson' => 'go-web/01-routers#Echo',
            'a' => <<<'MD'
Обработчик Echo **возвращает** `error`, а ответ из неё делает один общий `HTTPErrorHandler`.

```go
func show(c *echo.Context) error {
	task, err := store.Find(c.Request().Context(), c.Param("id"))
	if errors.Is(err, ErrNotFound) {
		return echo.NewHTTPError(http.StatusNotFound, "задача не найдена")
	}
	if err != nil {
		return err
	}
	return c.JSON(http.StatusOK, task)
}
```

- `echo.NewHTTPError` — код и текст для клиента;
- любая другая ошибка — `500` без подробностей, а подробности пишутся в лог.

**Плюс:** привычный для Go стиль, и труднее забыть `return` после ответа. В Gin обработчик ничего не возвращает: после `c.JSON(...)` без `return` код пойдёт дальше и допишет второй ответ. Похожего порядка добиваются через `c.Error(err)` и общий middleware.

В v5 контекст — структура `*echo.Context`, в v4 был интерфейс.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Почему GORM не обновил поле на false или 0?',
            'source' => 'https://gorm.io/docs/update.html',
            'lesson' => 'go-web/02-database#GORM',
            'a' => <<<'MD'
`Updates` со **структурой** берёт только ненулевые поля. В Go нельзя отличить «не задано» от `false`, `0` и `""`, и GORM считает их незаданными.

```go
db.Model(&user).Updates(User{Name: "Аня", Active: false})      // active не изменится
db.Model(&user).Updates(map[string]any{"active": false})       // изменится
db.Model(&user).Select("Active").Updates(User{Active: false})  // изменится
```

То же в условиях: `db.Where(&User{Active: false})` не добавит условие, и выборка вернёт **всех**.

`Save()` записывает все поля, но может затереть чужие изменения.

Для `PATCH` удобна структура с указателями: `Active *bool`. `nil` — поле не прислали, указатель на `false` — прислали `false`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'GORM, sqlc или чистый SQL: что выбрать для работы с базой в Go?',
            'source' => 'https://docs.sqlc.dev/en/latest/',
            'lesson' => 'go-web/02-database#Как выбрать',
            'a' => <<<'MD'
- **pgx или database/sql** — пишете SQL и читаете строки сами. Полный контроль, много однообразного кода.
- **sqlc** — пишете SQL, генератор создаёт методы и структуры. Опечатка в колонке видна при генерации. Неудобно, когда набор фильтров меняется.
- **GORM** — быстрый старт, связи и хуки. Цена: скрытые запросы, рефлексия, пропуск нулевых значений.
- Построители запросов, например squirrel, — для меняющихся фильтров.

**Для сервиса с понятным набором запросов** часто берут sqlc с pgx: SQL виден целиком, типы проверены.

Что бы вы ни выбрали: передавайте `context`, проверяйте каждую ошибку, настраивайте пул, а миграции ведите отдельным инструментом: goose или golang-migrate.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как проверять входные данные в Go-сервисе?',
            'source' => 'https://pkg.go.dev/github.com/go-playground/validator/v10',
            'lesson' => 'go-web/03-service#Проверка входных данных',
            'a' => <<<'MD'
`encoding/json` сам почти ничего не проверяет: пропущенное поле станет нулевым значением, лишнее будет отброшено.

**Обычный набор:**

1. ограничить размер тела: `http.MaxBytesReader`;
2. разобрать JSON в **отдельную структуру запроса**, а не в модель базы;
3. проверить правила: теги `validate` или, в Gin, `binding`;
4. вернуть `400` или `422` с понятным списком полей.

```go
type createTask struct {
	Title    string `json:"title" binding:"required,max=200"`
	Priority *int   `json:"priority" binding:"omitempty,min=0,max=5"`
}
```

**Подвох:** `required` считает нулевое значение отсутствием, поэтому `"priority": 0` с `required` не пройдёт. Когда ноль допустим, нужен указатель.

`json.Decoder` с `DisallowUnknownFields()` найдёт опечатки клиента. Правила, которым нужна база, проверяет сервис, а окончательно — индекс.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как организовать код Go-сервиса, чтобы не зависеть от фреймворка?',
            'source' => 'https://go.dev/doc/modules/layout',
            'lesson' => 'go-web/03-service#Как разложить код',
            'a' => <<<'MD'
```text
cmd/api/main.go          сборка зависимостей и запуск
internal/task/           логика: Service, интерфейс Store
internal/task/postgres/  хранение
internal/httpapi/        обработчики и маршруты
```

- **Обработчик** только разбирает запрос, вызывает сервис и собирает ответ. `gin.Context` дальше него не идёт.
- **Сервис** получает `context.Context` и обычные типы, возвращает свои ошибки: `ErrNotFound`.
- **Интерфейс** объявляет тот, кто им **пользуется**, и он маленький.
- Зависимости собираются руками в `main`, отдельный контейнер обычно не нужен.

`internal` запрещает импорт из других модулей.

Начинать с десятка слоёв не нужно: для маленького сервиса хватит одного пакета. Папка `utils` — признак, что код не нашёл своего места.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как тестировать HTTP-обработчики в Go?',
            'source' => 'https://pkg.go.dev/net/http/httptest',
            'lesson' => 'go-web/03-service#Тесты обработчиков',
            'a' => <<<'MD'
Пакет `httptest` запускает обработчик без сети:

```go
func TestCreateTask(t *testing.T) {
	router := NewRouter(&fakeStore{})
	request := httptest.NewRequest(http.MethodPost, "/api/tasks", strings.NewReader(`{"title":""}`))
	response := httptest.NewRecorder()

	router.ServeHTTP(response, request)

	if response.Code != http.StatusUnprocessableEntity {
		t.Fatalf("код %d, тело %s", response.Code, response.Body)
	}
}
```

Работает с `net/http`, chi, Gin и Echo: все они — `http.Handler`. У Fiber свой `app.Test`.

- Случаи складывают в таблицу и запускают через `t.Run`.
- `httptest.NewServer` поднимает настоящий сервер: удобно подменить чужой API.
- Хранилище проверяют на настоящей базе, например через testcontainers: поддельная не покажет ошибок SQL.
- Запуск с `-race` ловит гонки.
MD,
        ],
    ],
];
