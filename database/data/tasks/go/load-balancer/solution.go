package task

import (
	"context"
	"errors"
	"fmt"
	"sync/atomic"
)

var ErrNoBackends = errors.New("no backends")

type Backend interface {
	Do(ctx context.Context, request string) (string, error)
}

type Balancer struct {
	backends []Backend
	next     atomic.Uint64
}

func NewBalancer(backends []Backend) *Balancer {
	return &Balancer{backends: backends}
}

func (b *Balancer) Do(ctx context.Context, request string) (string, error) {
	total := uint64(len(b.backends))
	if total == 0 {
		return "", ErrNoBackends
	}

	start := b.next.Add(1) - 1
	var errs []error
	for i := range total {
		if err := ctx.Err(); err != nil {
			return "", err
		}
		index := (start + i) % total
		response, err := b.backends[index].Do(ctx, request)
		if err == nil {
			return response, nil
		}
		errs = append(errs, fmt.Errorf("backend %d: %w", index, err))
	}
	return "", errors.Join(errs...)
}
