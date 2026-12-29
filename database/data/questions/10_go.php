<?php

$interview = ['Хабр: интересное собеседование по Go', 'https://habr.com/ru/articles/853150/'];

return [
    'slug' => 'go',
    'name' => 'Go',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Чем массив отличается от среза в Go? Как устроен срез?',
            'source' => 'https://go.dev/blog/slices-intro',
            'lesson' => 'go/02-slices-maps#Срез — это окно в массив',
            'a' => <<<'MD'
**Массив** `[3]int` — значение фиксированной длины, длина входит в тип. При присваивании и передаче в функцию копируется **целиком**.

**Срез** `[]int` — маленькая структура из трёх полей: указатель на массив, длина `len` и ёмкость `cap`. При передаче копируется эта структура, а **данные общие**.

```go
arr := [3]int{1, 2, 3}
copyArr := arr
copyArr[0] = 100
fmt.Println(arr) // → [1 2 3]

s := []int{1, 2, 3, 4}
part := s[1:3]
part[0] = 100
fmt.Println(s, len(part), cap(part)) // → [1 100 3 4] 2 3
```

`append` пишет в тот же массив, если хватает ёмкости, иначе выделяет новый и копирует. Поэтому результат всегда присваивают: `s = append(s, x)`. Если размер известен заранее, выделяйте сразу: `make([]T, 0, n)`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что произойдёт, если сделать append к срезу внутри функции?',
            'source' => 'https://go.dev/blog/slices',
            'lesson' => 'go/02-slices-maps#Срез — это окно в массив',
            'origin' => $interview,
            'a' => <<<'MD'
Функция получает **копию заголовка** среза. Изменения элементов видны снаружи (массив общий), а новая длина — нет.

```go
package main

import "fmt"

func add(s []int) { s = append(s, 99) }

func main() {
	a := make([]int, 3, 6) // есть запас ёмкости
	add(a)
	fmt.Println(a, len(a)) // → [0 0 0] 3
	fmt.Println(a[:4])     // → [0 0 0 99]

	b := make([]int, 3) // cap == len, append выделит новый массив
	add(b)
	fmt.Println(b, cap(b)) // → [0 0 0] 3
}
```

В первом случае 99 **записалось** в общий массив, просто `a` со своей длиной 3 его не показывает. Отсюда неприятный баг: два `append` к одному срезу с запасом ёмкости перезаписывают данные друг друга.

Как правильно: возвращать новый срез (`return append(s, 99)`) или передавать указатель. Чтобы отрезать лишнюю ёмкость, есть полный срез `s[a:b:b]` или `slices.Clone`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как устроена map в Go? Что будет при чтении и записи в nil map?',
            'source' => 'https://go.dev/blog/swisstable',
            'lesson' => 'go/02-slices-maps#map',
            'origin' => $interview,
            'a' => <<<'MD'
`map` — хеш-таблица, поиск в среднем O(1). Ключ должен быть сравнимым типом (`comparable`): срез, map и функция ключом быть не могут.

```go
var m map[string]int // nil map
fmt.Println(m["x"], len(m)) // → 0 0
v, ok := m["x"]
fmt.Println(v, ok) // → 0 false
for range m {
	fmt.Println("не выполнится")
}
fmt.Println("end") // → end
```

- **Чтение, `len`, `range`, `delete`** на nil map безопасны. **Запись — паника**: `assignment to entry in nil map`. Нужен `make(map[string]int)`.
- Порядок обхода **намеренно случайный**.
- **Одновременная запись** из нескольких горутин — фатальная ошибка `concurrent map writes`, её нельзя поймать `recover`. Нужен `sync.RWMutex` или `sync.Map`.
- Взять адрес элемента `&m[k]` нельзя: при росте элементы переезжают.

**Устройство.** До Go 1.24: бакеты по 8 элементов, цепочки переполнения, средняя загрузка 6.5, постепенная «эвакуация» при росте. С **Go 1.24** реализация другая — **Swiss table** (группы по 8 слотов с управляющим словом, открытая адресация). На собеседованиях часто ждут старое описание: расскажите его и добавьте, что с 1.24 оно изменилось.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Почему len("Привет") в Go не равен 6? Что такое руна?',
            'source' => 'https://go.dev/blog/strings',
            'lesson' => 'go/02-slices-maps#Строки',
            'origin' => $interview,
            'a' => <<<'MD'
Строка в Go — неизменяемая последовательность **байтов** (обычно UTF-8). Кириллическая буква занимает 2 байта. **Руна** (`rune`, псевдоним `int32`) — один символ Unicode (code point).

```go
s := "Привет"
fmt.Println(len(s), len([]rune(s)), utf8.RuneCountInString(s)) // → 12 6 6
fmt.Println(string([]rune(s)[0])) // → П
for i := range "Да!" {
	fmt.Print(i, " ")
}
fmt.Println() // → 0 2 4 
```

- `s[i]` — это **байт**, а `for i, r := range s` идёт по рунам, причём `i` — смещение в байтах.
- `s[0] = 'п'` не скомпилируется: строки неизменяемы. Преобразуйте в `[]rune` и обратно.
- Склейка в цикле через `+=` каждый раз создаёт новую строку, используйте `strings.Builder`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как устроены интерфейсы в Go? Почему интерфейс с nil-указателем внутри не равен nil?',
            'source' => 'https://go.dev/doc/faq#nil_error',
            'lesson' => 'go/03-structs-interfaces#Ловушка: nil внутри интерфейса',
            'origin' => $interview,
            'a' => <<<'MD'
Интерфейс реализуется **неявно**: если у типа есть нужные методы, он подходит. `implements` писать не нужно.

Значение интерфейса — это пара **(тип, значение)**. Оно равно `nil`, только если **оба** поля пустые:

```go
package main

import "fmt"

type MyErr struct{}

func (*MyErr) Error() string { return "my error" }

func do() error {
	var e *MyErr // nil-указатель
	return e     // интерфейс (тип *MyErr, значение nil)
}

func main() {
	err := do()
	fmt.Println(err == nil) // → false
}
```

Поэтому функция, возвращающая `error`, при успехе должна делать явный `return nil`.

Хорошие практики: маленькие интерфейсы (1–3 метода), объявлять их **там, где используют**, а не рядом с реализацией; «принимайте интерфейсы, возвращайте структуры».
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Как в Go обрабатывают ошибки? Что делают errors.Is и errors.As?',
            'source' => 'https://go.dev/blog/go1.13-errors',
            'lesson' => 'go/04-errors-tests#Оборачивайте ошибки',
            'a' => <<<'MD'
Ошибка — обычное значение типа `error`, его возвращают последним и проверяют сразу. Исключений нет.

```go
package main

import (
	"errors"
	"fmt"
)

var ErrNotFound = errors.New("not found") // ошибка-значение (sentinel)

type ValidationError struct{ Field string }

func (e *ValidationError) Error() string { return "bad field " + e.Field }

func load(id int) error {
	if id == 0 {
		return &ValidationError{Field: "id"}
	}
	return fmt.Errorf("load user %d: %w", id, ErrNotFound) // %w оборачивает
}

func main() {
	err := load(7)
	fmt.Println(err)                          // → load user 7: not found
	fmt.Println(err == ErrNotFound)           // → false
	fmt.Println(errors.Is(err, ErrNotFound))  // → true

	var ve *ValidationError
	fmt.Println(errors.As(load(0), &ve), ve.Field) // → true id
}
```

- `errors.Is` ищет **конкретное значение** по цепочке обёрток, `errors.As` — ошибку **нужного типа**.
- `%w` сохраняет цепочку, `%v` — только текст.
- Добавляйте контекст («что делали»), и либо логируйте ошибку, либо возвращайте её, но не оба сразу.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает defer? Что вернёт функция, если defer меняет результат?',
            'source' => 'https://go.dev/blog/defer-panic-and-recover',
            'lesson' => 'go/01-start#defer',
            'origin' => $interview,
            'a' => <<<'MD'
`defer` откладывает вызов до выхода из функции (в том числе при панике). Порядок — **LIFO**. Аргументы вычисляются **сразу**, в момент `defer`.

```go
package main

import "fmt"

func unnamed() int {
	x := 1
	defer func() { x++ }()
	return x // результат скопирован до defer
}

func named() (x int) {
	x = 1
	defer func() { x++ }()
	return x // defer меняет саму переменную результата
}

func main() {
	fmt.Println(unnamed(), named()) // → 1 2

	i := 1
	defer fmt.Println("аргумент вычислен сразу:", i)
	i = 5
	fmt.Println("i =", i)
	// → i = 5
	// → аргумент вычислен сразу: 1
}
```

Ловушка: `defer f.Close()` в длинном цикле закроет файлы только в конце **функции**. Вынесите тело цикла в отдельную функцию.

`recover()` ловит панику только внутри отложенной функции и **только в той же горутине**. Паника в другой горутине без своего `recover` завершит всю программу.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое горутина и чем она отличается от потока ОС?',
            'source' => 'https://go.dev/doc/effective_go#goroutines',
            'lesson' => 'go/05-goroutines#Горутина',
            'a' => <<<'MD'
Горутина — функция, которую выполняет **планировщик Go** поверх потоков ОС. Стек начинается примерно с 2 КБ и растёт, поэтому горутин могут быть сотни тысяч; у потока ОС стек обычно мегабайты, а переключение идёт через ядро.

**Модель G-M-P:**
- **G** — горутина;
- **M** — поток ОС;
- **P** — логический процессор с локальной очередью горутин; их число задаёт `GOMAXPROCS` (по умолчанию — доступные ядра, с Go 1.25 учитывается лимит CPU контейнера).

M выполняет G, только удерживая P. Если очередь P пуста, он «ворует» работу у других (work stealing). При блокирующем системном вызове P передаётся другому потоку, а сетевые ожидания обслуживает netpoller, не занимая поток. С Go 1.14 планировщик вытесняет и долгие циклы без вызовов функций.

Важно: `main` не ждёт горутины. Программа завершится, даже если они не закончили, поэтому нужен `sync.WaitGroup` или канал.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем буферизованный канал отличается от небуферизованного? Что будет при операциях с закрытым и nil-каналом?',
            'source' => 'https://go.dev/ref/spec#Close',
            'lesson' => 'go/05-goroutines#Канал',
            'origin' => $interview,
            'a' => <<<'MD'
- **Небуферизованный** `make(chan T)`: отправитель и получатель встречаются — отправка блокируется, пока кто-то не примет.
- **Буферизованный** `make(chan T, n)`: отправка блокируется, только если буфер полон, приём — если он пуст.

| Операция | nil-канал | закрытый | открытый |
|---|---|---|---|
| чтение | блокируется навсегда | сразу: остаток буфера, затем нулевое значение, `ok == false` | ждёт данные |
| запись | блокируется навсегда | **паника** | ждёт получателя или место |
| `close` | **паника** | **паника** | закрывает |

```go
ch := make(chan string, 2)
ch <- "a"
close(ch)
v, ok := <-ch
fmt.Println(v, ok) // → a true
v, ok = <-ch
fmt.Printf("%q %v\n", v, ok) // → "" false
```

Правила: канал закрывает **отправитель** (и только один раз), закрывать канал необязательно — это сигнал «данных больше не будет». `for v := range ch` завершится сам после закрытия. nil-канал полезен в `select`, чтобы временно отключить ветку.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое context и как правильно его использовать?',
            'source' => 'https://pkg.go.dev/context',
            'lesson' => 'go/06-sync-context#context',
            'a' => <<<'MD'
`context.Context` передаёт по цепочке вызовов **отмену, дедлайн** и данные запроса.

```go
ctx, cancel := context.WithTimeout(context.Background(), 10*time.Millisecond)
defer cancel() // всегда, иначе утечёт таймер

select {
case <-time.After(time.Second):
	fmt.Println("готово")
case <-ctx.Done():
	fmt.Println(ctx.Err()) // → context deadline exceeded
}
```

Правила:
- `ctx` — **первый аргумент** функции, в структурах его не хранят;
- отмена **кооперативная**: контекст никого не убивает, горутина сама должна следить за `ctx.Done()`;
- передавайте `ctx` в `db.QueryContext`, `http.NewRequestWithContext`;
- в обработчике HTTP берите `r.Context()`: он отменится, если клиент отключился;
- `WithValue` — только для данных запроса (trace id, пользователь), а не для необязательных параметров.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое утечка горутин? Приведите пример и способ исправить.',
            'source' => 'https://go.dev/blog/pipelines',
            'lesson' => 'go/05-goroutines#Утечка горутин',
            'origin' => ['Хабр: пул задач МТС для собеседований по Go', 'https://habr.com/ru/companies/ru_mts/articles/909158/'],
            'a' => <<<'MD'
Утечка — горутина навсегда заблокирована и не завершается; её память не освобождается. Самый частый пример с собеседований — таймаут вокруг медленной функции:

```go
func call(ctx context.Context) (string, error) {
	ch := make(chan string) // проблема: небуферизованный
	go func() { ch <- slow() }()
	select {
	case v := <-ch:
		return v, nil
	case <-ctx.Done():
		return "", ctx.Err() // читать из ch больше некому
	}
}
```

Если сработал таймаут, горутина **навсегда** зависнет на `ch <- ...`. Это не deadlock (программа работает), а утечка.

**Исправление:** `make(chan string, 1)` — отправка в буфер пройдёт и без получателя, горутина завершится. Ещё лучше, если сама `slow(ctx)` умеет прерываться по контексту, иначе она всё равно доработает вхолостую.

Как искать: `runtime.NumGoroutine()`, профиль goroutine в `pprof`, библиотека `goleak` в тестах.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Когда использовать каналы, а когда мьютексы? Чем Mutex отличается от RWMutex?',
            'source' => 'https://go.dev/wiki/MutexOrChannel',
            'lesson' => 'go/06-sync-context#Гонка данных',
            'a' => <<<'MD'
- **Канал** — передать данные или владение ими, раздать работу, сообщить о событии или отмене.
- **Мьютекс** — защитить общее состояние: кеш, счётчик, map.
- **`sync/atomic`** — одиночный счётчик или флаг (`atomic.Int64`).

`sync.RWMutex` позволяет многим читателям работать одновременно (`RLock`), писатель (`Lock`) — один. Выигрывает, только если чтений намного больше и они не мгновенные; иначе обычный `Mutex` быстрее.

Ошибки:
- копирование структуры с мьютексом (ловит `go vet`): методы делайте с указательным получателем;
- мьютекс **не рекурсивный**: повторный `Lock` в той же горутине — deadlock;
- HTTP-запрос или запись в канал под блокировкой;
- блокировка есть при записи, но забыта при чтении — это всё равно гонка.

Проверяйте тесты с флагом `-race`: детектор находит гонки, которые реально случились при запуске.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает select в Go?',
            'source' => 'https://go.dev/ref/spec#Select_statements',
            'lesson' => 'go/05-goroutines#select',
            'a' => <<<'MD'
`select` ждёт сразу несколько операций с каналами и выполняет ту, что готова.

- Готовы несколько — выбирается **случайная** (приоритета по порядку нет).
- Не готова ни одна — блокируется, а при наличии `default` сразу выполняет его.
- `select {}` блокирует навсегда.

```go
jobs := make(chan int, 1)
trySend := func(v int) bool {
	select {
	case jobs <- v:
		return true
	default: // очередь полна — не ждём
		return false
	}
}
fmt.Println(trySend(1), trySend(2)) // → true false
```

Типичное применение — цикл воркера: одна ветка читает задачи, другая — `<-ctx.Done()`. `default` в таком цикле без паузы превращает его в пустое сжигание CPU.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Когда использовать указательный получатель метода, а когда значение?',
            'source' => 'https://go.dev/wiki/CodeReviewComments#receiver-type',
            'lesson' => 'go/03-structs-interfaces#Структура и метод',
            'a' => <<<'MD'
**Указатель** `func (u *User) Rename()`: метод меняет объект; структура большая; внутри есть `sync.Mutex` или другое, что нельзя копировать.
**Значение** `func (m Money) String()`: маленький неизменяемый тип.

Если хотя бы одному методу нужен указатель, обычно делают указательными **все** методы типа.

Важная деталь про интерфейсы: в набор методов значения `T` входят только методы с получателем-значением, а у `*T` — и те и другие. Поэтому, если `Save` объявлен на `*User`, интерфейс реализует `*User`, но не `User`:

```go
var s Saver = User{}  // ошибка компиляции: method Save has pointer receiver
var s Saver = &User{} // ок
```
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает сборщик мусора в Go? Что такое escape analysis?',
            'source' => 'https://go.dev/doc/gc-guide',
            'lesson' => 'go/08-runtime#Стек, куча и сборщик мусора',
            'a' => <<<'MD'
GC в Go — **конкурентный, трёхцветный mark-and-sweep**, без поколений и без перемещения объектов. Почти вся работа идёт параллельно с программой, паузы stop-the-world обычно меньше миллисекунды.

Настройки:
- `GOGC` (по умолчанию 100) — сборка начнётся, когда куча вырастет примерно на 100% от живых данных. Больше — реже GC, больше памяти;
- `GOMEMLIMIT` — мягкий лимит памяти, полезен в контейнерах.

**Escape analysis** — компилятор решает, где разместить переменную. Если ссылка переживает функцию (вернули указатель, положили в интерфейс, захватили горутиной), переменная «убегает» **в кучу** и создаёт работу для GC; иначе остаётся на стеке, и это почти бесплатно. Посмотреть: `go build -gcflags=-m`.

Как снижать нагрузку: заранее задавать ёмкость срезов, `strings.Builder`, `sync.Pool` для часто создаваемых буферов. Сначала измерьте через `pprof` и бенчмарки (`go test -bench . -benchmem`).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что выведет цикл с горутинами, захватывающими переменную цикла?',
            'source' => 'https://go.dev/blog/loopvar-preview',
            'lesson' => 'go/05-goroutines#Горутина',
            'origin' => $interview,
            'a' => <<<'MD'
```go
var wg sync.WaitGroup
var mu sync.Mutex
sum := 0
for i := 0; i < 3; i++ {
	wg.Add(1)
	go func() {
		defer wg.Done()
		mu.Lock()
		sum += i
		mu.Unlock()
	}()
}
wg.Wait()
fmt.Println(sum) // → 3
```

- **С Go 1.22** у каждой итерации **своя** переменная `i`: горутины увидят 0, 1, 2 (порядок не гарантирован), сумма 3.
- **До Go 1.22** переменная была одна на весь цикл, и горутины чаще всего видели 3, 3, 3. Лечили копией `i := i` или передачей аргументом `go func(i int){...}(i)`.

Поведение зависит от версии в `go.mod`. На собеседовании назовите оба варианта.

Второй подвох таких задач: без `wg.Wait()` функция `main` может завершиться раньше, и не выведется ничего. С Go 1.25 вместо `Add`/`Done` есть `wg.Go(func() {...})`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как написать HTTP-сервис на Go и корректно его остановить?',
            'source' => 'https://pkg.go.dev/net/http#Server.Shutdown',
            'lesson' => 'go/07-http-db#Корректная остановка',
            'a' => <<<'MD'
Для большинства сервисов хватает стандартной библиотеки: с Go 1.22 `ServeMux` понимает метод и параметры пути.

```go
mux := http.NewServeMux()
mux.HandleFunc("GET /players/{id}", func(w http.ResponseWriter, r *http.Request) {
	id := r.PathValue("id")
	w.Header().Set("Content-Type", "application/json")
	json.NewEncoder(w).Encode(map[string]string{"id": id})
})

srv := &http.Server{
	Addr:              ":8080",
	Handler:           mux,
	ReadHeaderTimeout: 5 * time.Second, // без таймаутов сервер уязвим к медленным клиентам
}

ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
defer stop()

go func() {
	if err := srv.ListenAndServe(); !errors.Is(err, http.ErrServerClosed) {
		log.Fatal(err)
	}
}()

<-ctx.Done()
shutdownCtx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
defer cancel()
srv.Shutdown(shutdownCtx) // перестаёт принимать новые и ждёт текущие запросы
```

Что ещё спросят:
- каждый запрос обслуживает **своя горутина**, поэтому общее состояние защищайте;
- `http.DefaultClient` **не имеет таймаута** — создавайте свой `http.Client{Timeout: ...}`;
- `resp.Body.Close()` обязателен, иначе соединение не вернётся в пул;
- `Shutdown` не закрывает WebSocket-соединения, их завершают отдельно.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работать с БД в Go? Что такое пул соединений в database/sql?',
            'source' => 'https://go.dev/doc/database/manage-connections',
            'lesson' => 'go/07-http-db#База',
            'a' => <<<'MD'
`sql.DB` — это **не соединение, а пул**. Его создают один раз на приложение и делят между горутинами.

```go
db.SetMaxOpenConns(25)
db.SetMaxIdleConns(25)
db.SetConnMaxLifetime(5 * time.Minute)

rows, err := db.QueryContext(ctx, `SELECT id, name FROM players WHERE club_id = $1`, clubID)
if err != nil {
	return nil, fmt.Errorf("select players: %w", err)
}
defer rows.Close() // иначе соединение не вернётся в пул

for rows.Next() {
	var p Player
	if err := rows.Scan(&p.ID, &p.Name); err != nil {
		return nil, err
	}
	players = append(players, p)
}
return players, rows.Err() // ошибка могла случиться посередине
```

- По умолчанию число открытых соединений **не ограничено** — под нагрузкой можно положить БД.
- `QueryRow(...).Scan()` без результата возвращает `sql.ErrNoRows`.
- Параметры — только через плейсхолдеры, не `fmt.Sprintf`.
- Транзакция: `tx, err := db.BeginTx(ctx, nil)`, сразу `defer tx.Rollback()` (после `Commit` он безвреден), в конце `tx.Commit()`.

ORM (GORM) в Go используют реже: популярны `pgx`, `sqlx` и генератор `sqlc`.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Чем Go отличается от PHP для веб-разработки?',
            'source' => 'https://go.dev/doc/faq',
            'lesson' => 'go/01-start#Go после PHP',
            'a' => <<<'MD'
| | PHP (FPM) | Go |
|---|---|---|
| Запуск | интерпретируется, байткод в OPcache | один скомпилированный бинарник |
| Модель | процесс на запрос, память чистится после ответа | **один долгоживущий процесс**, горутина на запрос |
| Параллельность | обычно последовательный код | горутины и каналы в языке |
| ООП | классы, наследование | структуры, композиция, неявные интерфейсы |
| Ошибки | исключения | возвращаемые значения `error` |
| Типы | проверяются при выполнении | при компиляции |

Что из этого следует: в Go глобальное состояние живёт между запросами, поэтому возможны **гонки и утечки**, которых в PHP-FPM почти не бывает.

Когда что: Laravel — бизнес-приложения и админки, где важна скорость разработки. Go — сетевые сервисы, потоковая обработка, много одновременных соединений (WebSocket), утилиты. Частая схема — основной продукт на Laravel, а нагруженный кусок вынесен в сервис на Go.
MD,
        ],
    ],
];
