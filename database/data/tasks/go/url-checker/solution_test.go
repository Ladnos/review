package task

import (
	"context"
	"errors"
	"net/http"
	"net/http/httptest"
	"sync/atomic"
	"testing"
	"time"
)

func TestCheck(t *testing.T) {
	var active, peak atomic.Int32
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		now := active.Add(1)
		for {
			old := peak.Load()
			if now <= old || peak.CompareAndSwap(old, now) {
				break
			}
		}
		time.Sleep(20 * time.Millisecond)
		active.Add(-1)
		if r.URL.Path == "/missing" {
			w.WriteHeader(http.StatusNotFound)
		}
	}))
	defer srv.Close()

	urls := []string{srv.URL + "/a", srv.URL + "/missing", "://bad", srv.URL + "/b", srv.URL + "/c", srv.URL + "/d"}
	got := Check(t.Context(), srv.Client(), urls, 2)

	want := []int{200, 404, 0, 200, 200, 200}
	for i, r := range got {
		if r.URL != urls[i] || r.Status != want[i] || (r.Err != nil) != (want[i] == 0) {
			t.Errorf("results[%d] = %+v", i, r)
		}
	}
	if peak.Load() > 2 {
		t.Errorf("одновременно было %d запросов", peak.Load())
	}
}

func TestCheckCancelled(t *testing.T) {
	ctx, cancel := context.WithCancel(t.Context())
	cancel()
	got := Check(ctx, http.DefaultClient, []string{"http://127.0.0.1:1"}, 1)
	if !errors.Is(got[0].Err, context.Canceled) {
		t.Fatalf("err = %v", got[0].Err)
	}
}
