# Мьютексы, гонки, context

## Гонка данных

`count++` — это три шага: прочитать, прибавить, записать. Две горутины могут прочитать одно значение, и одно прибавление потеряется.

```go
var mu sync.Mutex
var hits atomic.Int64
count := 0
var wg sync.WaitGroup
for range 1000 {
	wg.Go(func() {
		mu.Lock()
		count++
		mu.Unlock()
		hits.Add(1)
	})
}
wg.Wait()
fmt.Println(count, hits.Load()) // → 1000 1000
```

- `sync.Mutex` — защита нескольких связанных полей.
- `sync.RWMutex` — много чтений, мало записей. Для коротких операций может оказаться медленнее обычного.
- `sync/atomic` — один счётчик или флаг.
- Канал — когда данные **передают** от одной горутины к другой.

Правила: `defer mu.Unlock()` сразу после `Lock`; не держите блокировку во время запроса в сеть; не копируйте структуру с мьютексом.

Мьютекс в Go **не рекурсивный**: второй `Lock` в той же горутине — вечное ожидание. Чтение тоже нужно защищать: запись под блокировкой, а чтение без неё — всё равно гонка.

## Deadlock

Две горутины берут блокировки A и B в разном порядке и ждут друг друга. Лечение: единый порядок. Если спят **все** горутины, Go сам завершит программу с сообщением `all goroutines are asleep - deadlock!`.

## context

Контекст несёт **отмену**, **срок** и немного данных запроса.

```go
func work(ctx context.Context) error {
	select {
	case <-time.After(time.Second):
		return nil
	case <-ctx.Done():
		return ctx.Err()
	}
}

ctx, cancel := context.WithTimeout(context.Background(), 10*time.Millisecond)
defer cancel()
fmt.Println(work(ctx)) // → context deadline exceeded
```

Правила:

1. `ctx` — первый параметр функции, в структуре его не хранят.
2. `cancel` вызывают всегда, обычно через `defer`: иначе таймер живёт до срока.
3. Контекст **ничего не останавливает сам**. Код должен проверять `ctx.Done()` или передавать контекст дальше: в `http.NewRequestWithContext`, `db.QueryContext`.
4. В `WithValue` кладут id запроса, а не зависимости и параметры.

В HTTP-обработчике берите `r.Context()`: он отменится, если клиент закрыл страницу, и запрос к базе остановится вместе с ним.

## Проверь себя

1. Почему чтение под `RLock`, а запись без блокировки — всё равно гонка?
2. Что станет с дочерним контекстом при отмене родителя? А наоборот?
3. Как отменить пять запросов, если один упал? (`errgroup.WithContext`.)

## Источники

- [Детектор гонок](https://go.dev/doc/articles/race_detector)
- [Пакет context](https://pkg.go.dev/context)
- [Мьютекс или канал](https://go.dev/wiki/MutexOrChannel)
