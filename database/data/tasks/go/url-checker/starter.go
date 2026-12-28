package task

import (
	"context"
	"net/http"
)

type Result struct {
	URL    string
	Status int
	Err    error
}

func Check(ctx context.Context, client *http.Client, urls []string, limit int) []Result {
	panic("todo")
}
