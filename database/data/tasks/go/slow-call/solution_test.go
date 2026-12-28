package task

import (
	"context"
	"errors"
	"testing"
	"testing/synctest"
	"time"
)

func TestReturnsResultAndError(t *testing.T) {
	boom := errors.New("boom")
	if v, err := Call(t.Context(), func() (int, error) { return 7, nil }); v != 7 || err != nil {
		t.Fatal(v, err)
	}
	if _, err := Call(t.Context(), func() (int, error) { return 0, boom }); !errors.Is(err, boom) {
		t.Fatal(err)
	}
}

func TestTimeoutDoesNotLeak(t *testing.T) {
	synctest.Test(t, func(t *testing.T) {
		ctx, cancel := context.WithTimeout(t.Context(), time.Second)
		defer cancel()
		start := time.Now()
		_, err := Call(ctx, func() (int, error) { time.Sleep(time.Minute); return 1, nil })
		if !errors.Is(err, context.DeadlineExceeded) || time.Since(start) != time.Second {
			t.Fatal(err, time.Since(start))
		}
		time.Sleep(time.Hour) // slow давно закончилась: зависшую горутину synctest сочтёт ошибкой
	})
}
