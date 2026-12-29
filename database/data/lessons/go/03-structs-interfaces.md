# Структуры, методы, интерфейсы

## Структура и метод

```go
type Account struct {
	Owner   string
	balance int
}

func (a Account) Balance() int { return a.balance }

func (a *Account) Deposit(sum int) { a.balance += sum }

acc := Account{Owner: "Денис"}
acc.Deposit(50)
fmt.Println(acc.Balance()) // → 50
```

- **Получатель-значение** `(a Account)` работает с копией.
- **Получатель-указатель** `(a *Account)` меняет исходный объект.

Правило: если хоть один метод меняет объект, структура большая или содержит мьютекс — все методы делают на указателе.

**Связь с интерфейсами.** У значения `T` есть только методы с получателем-значением, у `*T` — и те, и другие. Если `Deposit` объявлен на указателе, интерфейс с `Deposit` выполняет `&acc`, но не `acc`: будет ошибка сборки `method has pointer receiver`.

## Композиция вместо наследования

Классов и `extends` нет. Структуру встраивают, и её методы становятся доступны напрямую:

```go
type Logger struct{ prefix string }

func (l Logger) Log(text string) string { return l.prefix + text }

type Service struct {
	Logger
	name string
}

s := Service{Logger: Logger{prefix: "[api] "}, name: "orders"}
fmt.Println(s.Log("старт")) // → [api] старт
```

## Интерфейс выполняется неявно

```go
type Notifier interface {
	Notify(text string) error
}

type Email struct{ to string }

func (e Email) Notify(text string) error {
	fmt.Println(e.to+":", text)
	return nil
}

func Greet(n Notifier) error { return n.Notify("привет") }

fmt.Println(Greet(Email{to: "ann"}))
// → ann: привет
// → <nil>
```

`Email` не объявляет, что реализует интерфейс. Отсюда два правила:

1. Интерфейс описывает **потребитель**, а не автор реализации.
2. Интерфейсы маленькие, часто из одного метода: `io.Reader`, `error`.

«Принимай интерфейсы, возвращай структуры»: тогда в тестах легко подставить подделку.

## Приведение типа

```go
var value any = "текст"
if s, ok := value.(string); ok {
	fmt.Println("строка", s) // → строка текст
}
switch v := value.(type) {
case int:
	fmt.Println("число", v)
default:
	fmt.Printf("%T\n", v) // → string
}
```

Без `ok` неверное приведение вызовет панику.

## Ловушка: nil внутри интерфейса

Интерфейс хранит тип и значение. Он равен `nil`, только если пусто **и то и другое**. Поэтому функция, которая возвращает `error`, должна возвращать именно `nil`, а не нулевой указатель своего типа.

```go
type MyErr struct{}

func (*MyErr) Error() string { return "сбой" }

func do() error {
	var e *MyErr
	return e
}

fmt.Println(do() == nil) // → false
```

Внутри интерфейса лежит тип `*MyErr` и пустое значение, а это уже не `nil`.

## Проверь себя

1. Почему значение `Account` нельзя передать туда, где нужен интерфейс с `Deposit`, а `&acc` можно?
2. Чем встраивание отличается от наследования?
3. Когда лучше не создавать интерфейс? (Пока есть одна реализация и нет нужды в подмене.)

## Источники

- [Методы и интерфейсы](https://go.dev/tour/methods/1)
- [Почему nil-ошибка не равна nil](https://go.dev/doc/faq#nil_error)
