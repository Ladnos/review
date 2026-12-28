package task

import (
	"context"
	"slices"
	"testing"
	"testing/synctest"
)

func gen(values ...int) <-chan int {
	ch := make(chan int)
	go func() {
		defer close(ch)
		for _, v := range values {
			ch <- v
		}
	}()
	return ch
}

func TestMergeAll(t *testing.T) {
	var got []int
	for v := range Merge(context.Background(), gen(1, 2, 3), gen(4), gen()) {
		got = append(got, v)
	}
	slices.Sort(got)
	if !slices.Equal(got, []int{1, 2, 3, 4}) {
		t.Fatalf("got %v", got)
	}
}

func TestMergeWithoutInputs(t *testing.T) {
	if _, ok := <-Merge(context.Background()); ok {
		t.Fatal("канал должен быть закрыт")
	}
}

// synctest падает, если после теста остались заблокированные горутины.
func TestCancelDoesNotLeak(t *testing.T) {
	synctest.Test(t, func(t *testing.T) {
		ctx, cancel := context.WithCancel(t.Context())
		ready, silent := make(chan int, 1), make(chan int)
		ready <- 1
		out := Merge(ctx, ready, silent)
		synctest.Wait() // одна горутина ждёт читателя, вторая — данных
		cancel()
		synctest.Wait()
		if _, ok := <-out; ok {
			t.Fatal("после отмены канал должен быть закрыт")
		}
	})
}
