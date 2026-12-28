# Старт: программа, типы, ошибки

## Первая программа

```bash
go mod init example.com/hello
go run .
go test ./...
gofmt -w .
```

```go
package main

import "fmt"

func divide(a, b int) (int, error) {
	if b == 0 {
		return 0, fmt.Errorf("деление %d на ноль", a)
	}
	return a / b, nil
}

func main() {
	result, err := divide(7, 2)
	fmt.Println(result, err) // → 3 <nil>
	if _, err := divide(1, 0); err != nil {
		fmt.Println("ошибка:", err) // → ошибка: деление 1 на ноль
	}
}
```

Что здесь важно:

- `:=` объявляет и присваивает, работает только внутри функций.
- Функция возвращает несколько значений. Ошибка — обычное значение, а не исключение.
- Неиспользованная переменная или импорт — ошибка компиляции.
- Заглавная буква в имени делает его видимым из других пакетов. `public` и `private` нет.

## Нулевые значения

Переменная без значения всегда определена: `0`, `""`, `false`, `nil`.

```go
var n int
var s string
var list []int
fmt.Println(n, s == "", list == nil, len(list)) // → 0 true true 0
```

## Типы строгие

`int` и `float64` не складываются без явного преобразования. Истинность тоже строгая: `if n` не скомпилируется, нужно `if n != 0`.

```go
price, qty := 99.5, 3
fmt.Println(price * float64(qty)) // → 298.5
```

## Управление

Цикл один — `for`, но форм несколько:

```go
for i := range 3 {
	fmt.Print(i, " ")
}
for i, word := range []string{"a", "b"} {
	fmt.Print(i, word, " ")
}
fmt.Println() // → 0 1 2 0a 1b
```

`switch` не требует `break`.

## defer

`defer` выполняет вызов при выходе из функции, даже при панике. Так закрывают файлы и соединения: сразу после открытия и проверки ошибки. Порядок обратный: последний отложенный выполнится первым.

## Проверь себя

1. Чем `var x = 5` отличается от `x := 5`?
2. Почему `defer file.Close()` пишут после проверки `err`?
3. Что напечатает `fmt.Println(7 / 2)`?

## Источники

- [A Tour of Go](https://go.dev/tour/)
- [Эффективный Go](https://go.dev/doc/effective_go)
