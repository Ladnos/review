# Gin, Echo, chi, Fiber: чем отличаются и что выбрать

В Go фреймворк нужен не всегда: `net/http` с версии 1.22 сам понимает `GET /tasks/{id}`. Фреймворк добавляет группы маршрутов, привязку и проверку JSON, готовые middleware.

По опросу JetBrains 2026 года: Gin — 48%, чистый `net/http` — 46%, chi и gorilla/mux — по 15%, Echo и Fiber — по 13%.

## Gin

```go
type createTask struct {
	Title string `json:"title" binding:"required,max=200"`
}

func requireToken(token string) gin.HandlerFunc {
	return func(c *gin.Context) {
		if c.GetHeader("Authorization") != "Bearer "+token {
			c.AbortWithStatusJSON(http.StatusUnauthorized, gin.H{"error": "нужен токен"})
			return
		}
		c.Next()
	}
}

func router() *gin.Engine {
	r := gin.New()
	r.Use(gin.Logger(), gin.Recovery())
	api := r.Group("/api", requireToken("secret"))
	api.POST("/tasks", func(c *gin.Context) {
		var input createTask
		if err := c.ShouldBindJSON(&input); err != nil {
			c.JSON(http.StatusUnprocessableEntity, gin.H{"error": err.Error()})
			return
		}
		c.JSON(http.StatusCreated, gin.H{"title": input.Title})
	})
	return r
}
```

- `return` в middleware **не останавливает** цепочку, её останавливает `Abort`.
- `BindJSON` сам отвечает `400`; `ShouldBindJSON` отдаёт ошибку вам.
- В горутину передавайте `c.Copy()`: сам `*gin.Context` после ответа используется повторно.

## Echo

```go
e := echo.New()
e.Use(middleware.RequestLogger(), middleware.Recover())
e.GET("/tasks/:id", func(c *echo.Context) error {
	task, err := store.Find(c.Request().Context(), c.Param("id"))
	if errors.Is(err, ErrNotFound) {
		return echo.NewHTTPError(http.StatusNotFound, "задача не найдена")
	}
	if err != nil {
		return err
	}
	return c.JSON(http.StatusOK, task)
})
```

Обработчик **возвращает ошибку**, а ответ из неё собирает общий `HTTPErrorHandler`. Обычная ошибка превращается в `500` без подробностей для клиента. Это Echo v5; в v4 контекст был интерфейсом `echo.Context`, без звёздочки.

## chi

```go
r := chi.NewRouter()
r.Use(middleware.RequestID, middleware.Recoverer)
r.Route("/api/tasks", func(r chi.Router) {
	r.Get("/{id}", func(w http.ResponseWriter, r *http.Request) {
		fmt.Fprint(w, chi.URLParam(r, "id"))
	})
})
```

Это только маршрутизатор с обычными `http.Handler`. Любой middleware для `net/http` подходит без переделки, и уйти с chi легко.

## Fiber

```go
app := fiber.New()
app.Get("/tasks/:id", func(c fiber.Ctx) error {
	return c.JSON(fiber.Map{"id": c.Params("id")})
})
```

Похож на Express и построен на **fasthttp**, а не на `net/http`. Отсюда две ловушки:

- обычные middleware для `net/http` нужно оборачивать адаптером;
- строки из `c.Params()` и `c.Body()` действительны **только внутри обработчика**: память используется повторно. Мы сохранили параметр трёх запросов `/aaaa`, `/bbbb`, `/cccc` и получили `[cccc cccc cccc]`. Если значение нужно дольше, скопируйте его: `strings.Clone(...)`.

## Что выбрать

- Небольшой сервис — `net/http` или chi.
- Команда хочет привычный набор — Gin: больше всего примеров и вакансий.
- Нравится возврат ошибок из обработчика — Echo.
- Fiber — когда замеры показали, что узкое место именно HTTP-слой. Обычно это база.

Держите логику отдельно от фреймворка: обработчик разбирает запрос, вызывает сервис и собирает ответ.

## Проверь себя

1. Middleware в Gin вернул `401`, но обработчик всё равно выполнился. Почему?
2. Почему нельзя сохранить `c.Params("id")` из Fiber в map?
3. Когда вы не станете брать фреймворк?

## Источники

- [Gin](https://gin-gonic.com/en/docs/)
- [Echo](https://echo.labstack.com/docs)
- [chi](https://github.com/go-chi/chi)
- [Fiber: память контекста](https://docs.gofiber.io/#zero-allocation)
- [Опрос JetBrains о Go](https://blog.jetbrains.com/go/2026/11/10/state-of-golang-2026/)
