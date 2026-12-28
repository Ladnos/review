package task

import (
	"context"
	"errors"
)

var ErrNoBackends = errors.New("no backends")

type Backend interface {
	Do(ctx context.Context, request string) (string, error)
}

type Balancer struct{}

func NewBalancer(backends []Backend) *Balancer { panic("todo") }

func (b *Balancer) Do(ctx context.Context, request string) (string, error) { panic("todo") }
