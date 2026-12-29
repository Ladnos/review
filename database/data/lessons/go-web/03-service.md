# Go-сервис целиком: проверка данных, структура, тесты

## Проверка входных данных

`encoding/json` почти ничего не проверяет: пропущенное поле станет нулём, лишнее исчезнет. Поэтому порядок такой:

1. ограничить размер тела: `http.MaxBytesReader`;
2. разобрать JSON в **отдельную структуру запроса**, а не в модель базы;
3. проверить правила: теги `validate`, в Gin — `binding`;
4. ответить `400` или `422` со списком полей.

```go
type createTask struct {
	Title    string `json:"title" binding:"required,max=200"`
	Priority *int   `json:"priority" binding:"omitempty,min=0,max=5"`
}
```

**Подвох.** `required` считает нулевое значение отсутствием, и `"priority": 0` с ним не пройдёт. Когда ноль законен, берут указатель: `nil` — не прислали, указатель на ноль — прислали ноль.

`DisallowUnknownFields()` у `json.Decoder` поймает опечатки в именах. Правила, которым нужна база, проверяет сервис, а уникальность в конце концов держит индекс.

## Как разложить код

```text
cmd/api/main.go          сборка зависимостей и запуск
internal/task/           логика: Service, интерфейс Store
internal/task/postgres/  хранение
internal/httpapi/        обработчики и маршруты
```

- **Обработчик** разбирает запрос, зовёт сервис, собирает ответ. `gin.Context` дальше него не идёт.
- **Сервис** получает `context.Context` и обычные типы, возвращает свои ошибки: `ErrNotFound`. В какой код HTTP их превратить, решает обработчик.
- **Интерфейс** объявляет тот, кто им пользуется: сервису нужны два метода хранилища — в интерфейсе два метода.
- **`main`** создаёт всё руками. Отдельный контейнер обычно не нужен.

Папку `internal` нельзя импортировать из другого модуля: это защита от случайных зависимостей. Маленькому сервису хватит одного пакета, а папка `utils` значит, что код не нашёл своего места.

Проверка на независимость: сколько файлов изменится, если заменить Gin на chi? Должна меняться одна папка.

## Тесты обработчиков

`httptest` запускает обработчик без сети:

```go
func TestCreateTaskRejectsEmptyTitle(t *testing.T) {
	router := NewRouter(&fakeStore{})
	request := httptest.NewRequest(http.MethodPost, "/api/tasks", strings.NewReader(`{"title":""}`))
	response := httptest.NewRecorder()

	router.ServeHTTP(response, request)

	if response.Code != http.StatusUnprocessableEntity {
		t.Fatalf("код %d, тело %s", response.Code, response.Body)
	}
}
```

Так проверяют `net/http`, chi, Gin и Echo: все они выполняют `http.Handler`. Чужой API подменяют настоящим маленьким сервером `httptest.NewServer`. Хранилище проверяют на настоящей базе, например через testcontainers: подделка не покажет ошибок в SQL. Запускайте с `-race`.

## Проверь себя

1. Почему `"priority": 0` не прошёл проверку `required`?
2. Кто решает, что `ErrNotFound` — это `404`?
3. Что не поймает тест с поддельным хранилищем?

## Источники

- [validator](https://pkg.go.dev/github.com/go-playground/validator/v10)
- [Структура модуля Go](https://go.dev/doc/modules/layout)
- [httptest](https://pkg.go.dev/net/http/httptest)
