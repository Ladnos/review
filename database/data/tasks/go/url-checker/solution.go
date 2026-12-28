package task

import (
	"context"
	"net/http"
	"sync"
)

type Result struct {
	URL    string
	Status int
	Err    error
}

func Check(ctx context.Context, client *http.Client, urls []string, limit int) []Result {
	results := make([]Result, len(urls))
	semaphore := make(chan struct{}, limit)
	var wg sync.WaitGroup

	for i, url := range urls {
		semaphore <- struct{}{}
		wg.Add(1)
		go func() {
			defer wg.Done()
			defer func() { <-semaphore }()
			status, err := fetchStatus(ctx, client, url)
			results[i] = Result{URL: url, Status: status, Err: err}
		}()
	}

	wg.Wait()
	return results
}

func fetchStatus(ctx context.Context, client *http.Client, url string) (int, error) {
	req, err := http.NewRequestWithContext(ctx, http.MethodGet, url, nil)
	if err != nil {
		return 0, err
	}
	resp, err := client.Do(req)
	if err != nil {
		return 0, err
	}
	defer resp.Body.Close()
	return resp.StatusCode, nil
}
