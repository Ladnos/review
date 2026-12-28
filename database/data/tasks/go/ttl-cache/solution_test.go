package task

import (
	"sync"
	"testing"
	"testing/synctest"
	"time"
)

func TestExpiration(t *testing.T) {
	synctest.Test(t, func(t *testing.T) {
		c := NewCache[string, int](time.Minute)
		defer c.Close()
		c.Set("a", 1)
		time.Sleep(40 * time.Second)
		c.Set("b", 2)
		if v, ok := c.Get("a"); !ok || v != 1 {
			t.Fatal("a должен быть жив")
		}
		time.Sleep(21 * time.Second)
		if v, ok := c.Get("a"); ok || v != 0 {
			t.Fatal("a должен истечь")
		}
		if c.Len() != 1 {
			t.Fatalf("Len = %d", c.Len())
		}
		c.Close() // повторный вызов в defer не должен паниковать
	})
}

func TestRace(t *testing.T) {
	c := NewCache[int, int](time.Millisecond)
	defer c.Close()
	var wg sync.WaitGroup
	for i := range 50 {
		wg.Go(func() {
			for j := range 100 {
				c.Set(j, i)
				c.Get(j)
				c.Len()
			}
		})
	}
	wg.Wait()
}
