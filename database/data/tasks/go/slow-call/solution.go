package task

import "context"

func Call(ctx context.Context, slow func() (int, error)) (int, error) {
	type result struct {
		value int
		err   error
	}
	ch := make(chan result, 1)
	go func() {
		value, err := slow()
		ch <- result{value, err}
	}()

	select {
	case r := <-ch:
		return r.value, r.err
	case <-ctx.Done():
		return 0, ctx.Err()
	}
}
