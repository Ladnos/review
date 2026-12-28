package task

import (
	"slices"
	"sync"
	"testing"
)

func drain(c *Client) (got []string) {
	for m := range c.Messages() {
		got = append(got, m)
	}
	return
}

func TestSlowClientIsDropped(t *testing.T) {
	h := NewHub(2)
	slow, fast := h.Subscribe(), h.Subscribe()
	var got []string
	for _, m := range []string{"1", "2", "3"} {
		h.Broadcast(m)
		got = append(got, <-fast.Messages())
	}
	if !slices.Equal(got, []string{"1", "2", "3"}) || h.Count() != 1 {
		t.Fatalf("fast=%v count=%d", got, h.Count())
	}
	if rest := drain(slow); !slices.Equal(rest, []string{"1", "2"}) {
		t.Fatalf("slow=%v", rest)
	}
	h.Unsubscribe(slow) // уже отключён
	h.Unsubscribe(fast)
	h.Unsubscribe(fast)
	if h.Count() != 0 {
		t.Fatal("hub должен быть пуст")
	}
}

func TestConcurrentUse(t *testing.T) {
	h := NewHub(1)
	var wg sync.WaitGroup
	for range 50 {
		wg.Go(func() {
			c := h.Subscribe()
			h.Broadcast("x")
			h.Unsubscribe(c)
			drain(c)
		})
	}
	wg.Wait()
	if h.Count() != 0 {
		t.Fatalf("count=%d", h.Count())
	}
}
