package task

import (
	"context"
	"errors"
	"sync"
	"sync/atomic"
	"testing"
)

type fake struct {
	name  string
	err   error
	calls atomic.Int32
	hook  func()
}

func (f *fake) Do(context.Context, string) (string, error) {
	f.calls.Add(1)
	if f.hook != nil {
		f.hook()
	}
	return f.name, f.err
}

func TestRoundRobin(t *testing.T) {
	a, b, c := &fake{name: "a"}, &fake{name: "b"}, &fake{name: "c"}
	lb := NewBalancer([]Backend{a, b, c})
	var wg sync.WaitGroup
	for range 300 {
		wg.Go(func() { lb.Do(t.Context(), "x") })
	}
	wg.Wait()
	for _, f := range []*fake{a, b, c} {
		if f.calls.Load() != 100 {
			t.Errorf("%s: %d вызовов", f.name, f.calls.Load())
		}
	}
}

func TestFailover(t *testing.T) {
	down := errors.New("down")
	bad, good := &fake{err: down}, &fake{name: "good"}
	if got, err := NewBalancer([]Backend{bad, good}).Do(t.Context(), "x"); got != "good" || err != nil {
		t.Fatal(got, err)
	}

	other := errors.New("other")
	b1, b2 := &fake{err: down}, &fake{err: other}
	_, err := NewBalancer([]Backend{b1, b2}).Do(t.Context(), "x")
	if !errors.Is(err, down) || !errors.Is(err, other) || b1.calls.Load() != 1 || b2.calls.Load() != 1 {
		t.Fatal(err, b1.calls.Load(), b2.calls.Load())
	}
}

func TestCancelStopsRetries(t *testing.T) {
	ctx, cancel := context.WithCancel(t.Context())
	bad, next := &fake{err: errors.New("x"), hook: cancel}, &fake{name: "next"}
	if _, err := NewBalancer([]Backend{bad, next}).Do(ctx, "x"); !errors.Is(err, context.Canceled) || next.calls.Load() != 0 {
		t.Fatal(err, next.calls.Load())
	}
}

func TestEmpty(t *testing.T) {
	if _, err := NewBalancer(nil).Do(t.Context(), "x"); !errors.Is(err, ErrNoBackends) {
		t.Fatal(err)
	}
}
