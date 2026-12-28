# Ошибки и тесты

## Оборачивайте ошибки

```go
var ErrNotFound = errors.New("не найдено")

type LimitError struct{ Max int }

func (e *LimitError) Error() string { return fmt.Sprintf("больше %d", e.Max) }

func find(id int) error {
	if id > 100 {
		return &LimitError{Max: 100}
	}
	return fmt.Errorf("пользователь %d: %w", id, ErrNotFound)
}

err := find(7)
fmt.Println(err, errors.Is(err, ErrNotFound)) // → пользователь 7: не найдено true

var limit *LimitError
fmt.Println(errors.As(find(500), &limit), limit.Max) // → true 100
```

- `%w` сохраняет исходную ошибку, `%v` превращает её в текст.
- `errors.Is` ищет конкретное значение во всей цепочке, `errors.As` — тип.
- `==` на обёрнутой ошибке не сработает.

**Правила:** добавляйте контекст («что делали»), а не «ошибка при...». Либо логируйте, либо возвращайте, но не оба сразу, иначе одна ошибка попадёт в лог пять раз.

## panic и recover

Паника — для ошибок программиста, а не для «файл не найден». `recover` работает только внутри `defer` и только в **той же** горутине: паника в запущенной вами горутине уронит всю программу.

## Табличные тесты

```go
package price

import "testing"

func TestDiscount(t *testing.T) {
	tests := []struct {
		name  string
		total int
		want  int
	}{
		{"без скидки", 999, 999},
		{"граница", 1000, 900},
	}
	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			if got := Discount(tt.total); got != tt.want {
				t.Errorf("Discount(%d) = %d, want %d", tt.total, got, tt.want)
			}
		})
	}
}
```

- Файл называется `*_test.go`, функция — `TestXxx`.
- `t.Errorf` продолжает тест, `t.Fatalf` останавливает.
- `t.Helper()`, `t.Cleanup()`, `t.TempDir()` упрощают подготовку.
- HTTP проверяют через `net/http/httptest` без настоящей сети.

```bash
go test -race -cover ./...
go test -run TestDiscount/граница ./price
go test -bench . -benchmem
```

`-race` находит гонки, но только в том коде, который реально выполнился.

## Проверь себя

1. Чем `errors.Is` отличается от `errors.As`?
2. Как проверить код, который зависит от времени? (Передать часы как зависимость или использовать `testing/synctest`.)
3. Почему `log.Fatal` в библиотеке — плохая идея? (Завершает программу, `defer` не выполнится.)

## Источники

- [Работа с ошибками](https://go.dev/blog/go1.13-errors)
- [Пакет testing](https://pkg.go.dev/testing)
