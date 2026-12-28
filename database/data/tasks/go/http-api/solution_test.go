package task

import (
	"net/http"
	"net/http/httptest"
	"strings"
	"sync"
	"testing"
)

func request(h http.Handler, method, path, body string) *httptest.ResponseRecorder {
	w := httptest.NewRecorder()
	h.ServeHTTP(w, httptest.NewRequest(method, path, strings.NewReader(body)))
	return w
}

func TestAPI(t *testing.T) {
	h := NewHandler()
	steps := []struct {
		method, path, body string
		status             int
		contains           string
	}{
		{"POST", "/notes", `{"text":"привет"}`, 201, `{"id":1,"text":"привет"}`},
		{"GET", "/notes/1", "", 200, `"text":"привет"`},
		{"GET", "/notes/2", "", 404, `"error"`},
		{"GET", "/notes/abc", "", 400, `"error"`},
		{"POST", "/notes", `{"text":"  "}`, 400, `"error"`},
		{"POST", "/notes", `{`, 400, `"error"`},
		{"POST", "/notes", `{"text":"` + strings.Repeat("a", 2<<20) + `"}`, 400, `"error"`},
	}
	for _, s := range steps {
		w := request(h, s.method, s.path, s.body)
		if w.Code != s.status || !strings.Contains(w.Body.String(), s.contains) {
			t.Errorf("%s %s: %d %.80s", s.method, s.path, w.Code, w.Body)
		}
		if ct := w.Header().Get("Content-Type"); ct != "application/json" {
			t.Errorf("%s %s: Content-Type %q", s.method, s.path, ct)
		}
	}
}

func TestConcurrentCreate(t *testing.T) {
	h := NewHandler()
	var wg sync.WaitGroup
	for range 100 {
		wg.Go(func() { request(h, "POST", "/notes", `{"text":"x"}`) })
	}
	wg.Wait()
	if w := request(h, "GET", "/notes/100", ""); w.Code != 200 {
		t.Fatalf("status %d", w.Code)
	}
}
