# База в Go: pgx, sqlc, GORM

| | Что пишете вы | Плюс | Минус |
| --- | --- | --- | --- |
| `database/sql`, pgx | SQL и чтение строк | Полный контроль | Много однообразного кода |
| sqlc | SQL, код создаёт генератор | Типы проверены до запуска | Неудобны запросы с меняющимися условиями |
| GORM | Методы и структуры | Быстрый старт, связи | Скрытые запросы и сюрпризы |

## sqlc

```sql
-- name: GetTask :one
SELECT id, title, done FROM tasks WHERE id = $1;
```

Команда `sqlc generate` создаст метод `GetTask(ctx, id)` с готовой структурой. Опечатка в имени колонки станет ошибкой генерации, а не ошибкой в проде.

## GORM

```go
type Task struct {
	ID        uint
	Title     string
	Done      bool
	ProjectID uint
	Project   Project
}

var tasks []Task
err := db.WithContext(ctx).Preload("Project").Where("done = ?", false).Find(&tasks).Error
```

**Связи не загружаются сами.** Без `Preload` поле `Project` останется пустой структурой: ни ошибки, ни дополнительного запроса.

**Нулевые значения пропускаются.** Главная ловушка GORM:

```go
db.Model(&task).Updates(Task{Title: "c", Done: false})        // обновит только title
db.Model(&task).Updates(map[string]any{"done": false})        // обновит done
db.Where(&Task{Title: "b", Done: false}).Find(&tasks)         // условия на done не будет
db.Where("title = ? AND done = ?", "b", false).Find(&tasks)   // правильно
```

**Ошибки проверяйте всегда:** они лежат в поле `Error`. `First` и `Take` возвращают `gorm.ErrRecordNotFound`, а `Find` на пустом результате ошибки не даёт.

Удаление без условия GORM не выполнит: вернёт `WHERE conditions required`.

**`AutoMigrate`** удобен для черновика, но не удаляет лишние колонки и не хранит историю. В проде берут goose или golang-migrate.

Почему так: в Go нельзя отличить «не задано» от `false`, `0` и `""`. Кроме map помогает `Select("Done")`. `Save()` пишет все поля, но может затереть чужие изменения. Для `PATCH` удобны указатели: `Done *bool`, где `nil` значит «не прислали».

А условие со структурой опаснее обновления: `Where(&User{Active: false})` не добавит ничего и вернёт **всех**.

## Общее для всех

- Передавайте `context`: запрос отменится вместе с HTTP-запросом.
- Настройте пул: `SetMaxOpenConns`, `SetMaxIdleConns`, `SetConnMaxLifetime`. Сумма по всем копиям сервиса не должна превышать `max_connections` базы.
- Для PostgreSQL драйвер — **pgx**; `lib/pq` встречается в старых проектах.
- Не подставляйте значения в текст запроса через `fmt.Sprintf`.

## Как выбрать

Набор запросов известен и понятен — sqlc с pgx: SQL виден целиком, типы проверены. Фильтры меняются от запроса к запросу — построитель вроде squirrel или GORM. Нужен полный контроль и немного запросов — чистый pgx. GORM выбирают ради скорости старта и платят скрытыми запросами.

## Проверь себя

1. `Updates(User{Active: false})` ничего не изменил. Почему?
2. Когда вы выберете sqlc вместо GORM?
3. Почему `AutoMigrate` не заменяет миграции?

## Источники

- [GORM: обновление](https://gorm.io/docs/update.html)
- [GORM: условия](https://gorm.io/docs/query.html#Struct-amp-Map-Conditions)
- [sqlc](https://docs.sqlc.dev/en/latest/)
- [Пул соединений](https://go.dev/doc/database/manage-connections)
