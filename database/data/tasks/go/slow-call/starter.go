package task

import "context"

func Call(ctx context.Context, slow func() (int, error)) (int, error) { panic("todo") }
