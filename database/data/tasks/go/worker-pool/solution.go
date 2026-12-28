package task

import (
	"context"
	"fmt"
	"sync"
)

type Job func(ctx context.Context) error

func Run(ctx context.Context, workers int, jobs <-chan Job) []error {
	var (
		wg   sync.WaitGroup
		mu   sync.Mutex
		errs []error
	)

	for range workers {
		wg.Add(1)
		go func() {
			defer wg.Done()
			for {
				select {
				case <-ctx.Done():
					return
				case job, ok := <-jobs:
					if !ok || ctx.Err() != nil {
						return
					}
					if err := safeRun(ctx, job); err != nil {
						mu.Lock()
						errs = append(errs, err)
						mu.Unlock()
					}
				}
			}
		}()
	}

	wg.Wait()
	return errs
}

func safeRun(ctx context.Context, job Job) (err error) {
	defer func() {
		if r := recover(); r != nil {
			err = fmt.Errorf("паника в задаче: %v", r)
		}
	}()
	return job(ctx)
}
