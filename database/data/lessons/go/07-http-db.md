# HTTP-сервис и база

## Сервер

```go
func NewServer(store Store) *http.Server {
	mux := http.NewServeMux()
	mux.HandleFunc("GET /users/{id}", func(w http.ResponseWriter, r *http.Request) {
		user, err := store.User(r.Context(), r.PathValue("id"))
		if errors.Is(err, ErrNotFound) {
			http.Error(w, "не найдено", http.StatusNotFound)
			return
		}
		if err != nil {
			slog.ErrorContext(r.Context(), "user", "err", err)
			http.Error(w, "внутренняя ошибка", http.StatusInternalServerError)
			return
		}
		w.Header().Set("Content-Type", "application/json")
		json.NewEncoder(w).Encode(user)
	})
	return &http.Server{
		Addr:              ":8080",
		Handler:           logging(mux),
		ReadHeaderTimeout: 5 * time.Second,
		WriteTimeout:      10 * time.Second,
	}
}

func logging(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		start := time.Now()
		next.ServeHTTP(w, r)
		slog.Info("request", "path", r.URL.Path, "took", time.Since(start))
	})
}
```

- Метод и `{id}` в шаблоне маршрута работают с Go 1.22, для простого сервиса фреймворк не нужен.
- Middleware — функция, которая оборачивает `http.Handler`.
- Без таймаутов медленные клиенты займут все соединения.
- После `http.Error` обязателен `return`.

Каждый запрос обслуживает **своя горутина**, поэтому общий счётчик или map защищают. Для исходящих запросов создавайте клиента с таймаутом: `http.Client{Timeout: 3 * time.Second}`, у `http.DefaultClient` его нет. И закрывайте `resp.Body`, иначе соединение не вернётся в пул.

## Корректная остановка

```go
ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
defer stop()

go func() {
	if err := srv.ListenAndServe(); !errors.Is(err, http.ErrServerClosed) {
		slog.Error("server", "err", err)
		stop()
	}
}()

<-ctx.Done()
shutdownCtx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
defer cancel()
srv.Shutdown(shutdownCtx)
```

Kubernetes и Docker присылают `SIGTERM`. `Shutdown` перестаёт принимать новые запросы и ждёт начатые.

WebSocket-соединения `Shutdown` не закрывает, их завершают отдельно.

## База

```go
db.SetMaxOpenConns(20)
db.SetMaxIdleConns(20)
db.SetConnMaxLifetime(30 * time.Minute)

rows, err := db.QueryContext(ctx, "SELECT id, name FROM users WHERE city = $1", city)
if err != nil {
	return nil, err
}
defer rows.Close()

var users []User
for rows.Next() {
	var u User
	if err := rows.Scan(&u.ID, &u.Name); err != nil {
		return nil, err
	}
	users = append(users, u)
}
return users, rows.Err()
```

`*sql.DB` — это **пул** соединений, его создают один раз на программу. По умолчанию число открытых соединений не ограничено. Забытый `rows.Close()` навсегда займёт соединение, забытый `rows.Err()` спрячет обрыв на середине.

Транзакция: `tx, err := db.BeginTx(ctx, nil)`, сразу `defer tx.Rollback()`, в конце `tx.Commit()`. После успешного `Commit` откат ничего не сделает.

`QueryRow(...).Scan()` без результата вернёт `sql.ErrNoRows`: это не сбой, а «не нашли». Значения передают через `$1`, а не склейкой строки.

## JSON

Кодируются только поля с заглавной буквы. Тег задаёт имя: `json:"name,omitempty"`. Отличить «не прислали» от «прислали 0» помогает указатель `*int`.

## Проверь себя

1. Почему `http.DefaultClient` опасен в проде?
2. Что будет, если в обработчике запустить горутину с `r.Context()` и ответить?
3. Где хранить бизнес-логику: в обработчике или отдельно? Почему?

## Источники

- [Маршруты в net/http](https://go.dev/blog/routing-enhancements)
- [Соединения с базой](https://go.dev/doc/database/manage-connections)
- [http.Server](https://pkg.go.dev/net/http#Server)
