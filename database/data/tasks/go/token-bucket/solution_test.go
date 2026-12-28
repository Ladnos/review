package task

import (
	"sync"
	"sync/atomic"
	"testing"
	"testing/synctest"
	"time"
)

func TestBurstAndRefill(t *testing.T) {
	synctest.Test(t, func(t *testing.T) { // время внутри synctest виртуальное
		l := NewLimiter(2, 3)
		for i, want := range []bool{true, true, true, false} {
			if got := l.Allow("a"); got != want {
				t.Fatalf("запрос %d: %v", i, got)
			}
		}
		if !l.Allow("b") {
			t.Fatal("у другого ключа своё ведро")
		}
		time.Sleep(500 * time.Millisecond)
		if !l.Allow("a") || l.Allow("a") {
			t.Fatal("за 0.5с должен накопиться ровно один жетон")
		}
		time.Sleep(time.Hour)
		allowed := 0
		for range 10 {
			if l.Allow("a") {
				allowed++
			}
		}
		if allowed != 3 {
			t.Fatalf("ведро переполнено: %d", allowed)
		}
	})
}

func TestConcurrent(t *testing.T) {
	synctest.Test(t, func(t *testing.T) {
		l := NewLimiter(1, 100)
		var allowed atomic.Int32
		var wg sync.WaitGroup
		for range 1000 {
			wg.Go(func() {
				if l.Allow("a") {
					allowed.Add(1)
				}
			})
		}
		wg.Wait()
		if allowed.Load() != 100 {
			t.Fatalf("allowed = %d", allowed.Load())
		}
	})
}
