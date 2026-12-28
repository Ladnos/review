package task

import "context"

type Job func(ctx context.Context) error

func Run(ctx context.Context, workers int, jobs <-chan Job) []error { panic("todo") }
