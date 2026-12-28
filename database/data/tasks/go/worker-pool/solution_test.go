package task

import (
	"context"
	"errors"
	"sync/atomic"
	"testing"
	"testing/synctest"
	"time"
)

func TestLimitsConcurrencyAndCollectsErrors(t *testing.T) {
	synctest.Test(t, func(t *testing.T) {
		var active, peak, done atomic.Int32
		boom := errors.New("boom")
		jobs := make(chan Job)
		go func() {
			defer close(jobs)
			for i := range 10 {
				jobs <- func(context.Context) error {
					peak.Store(max(peak.Load(), active.Add(1)))
					time.Sleep(time.Second)
					active.Add(-1)
					done.Add(1)
					if i == 3 {
						return boom
					}
					if i == 4 {
						panic("ой")
					}
					return nil
				}
			}
		}()
		start := time.Now()
		errs := Run(t.Context(), 3, jobs)
		if done.Load() != 10 || peak.Load() != 3 {
			t.Fatalf("done=%d peak=%d", done.Load(), peak.Load())
		}
		if len(errs) != 2 || !errors.Is(errors.Join(errs...), boom) {
			t.Fatalf("errs = %v", errs)
		}
		if took := time.Since(start); took != 4*time.Second {
			t.Fatalf("10 задач по 1с на 3 воркерах должны занять 4с, а не %v", took)
		}
	})
}

func TestGracefulShutdown(t *testing.T) {
	synctest.Test(t, func(t *testing.T) {
		ctx, cancel := context.WithCancel(t.Context())
		var started, finished atomic.Int32
		jobs := make(chan Job, 100)
		for range 100 {
			jobs <- func(context.Context) error {
				started.Add(1)
				time.Sleep(time.Second)
				finished.Add(1)
				return nil
			}
		}
		go func() {
			time.Sleep(1500 * time.Millisecond)
			cancel()
		}()
		Run(ctx, 2, jobs)
		if started.Load() != 4 || finished.Load() != 4 {
			t.Fatalf("started=%d finished=%d, ожидалось 4 и 4", started.Load(), finished.Load())
		}
	})
}
