package task

import (
	"encoding/json"
	"net/http"
	"strconv"
	"strings"
	"sync"
)

type Note struct {
	ID   int    `json:"id"`
	Text string `json:"text"`
}

type server struct {
	mu    sync.RWMutex
	notes map[int]Note
	next  int
}

func NewHandler() http.Handler {
	s := &server{notes: make(map[int]Note), next: 1}
	mux := http.NewServeMux()
	mux.HandleFunc("POST /notes", s.create)
	mux.HandleFunc("GET /notes/{id}", s.show)
	return mux
}

func (s *server) create(w http.ResponseWriter, r *http.Request) {
	var input struct {
		Text string `json:"text"`
	}
	r.Body = http.MaxBytesReader(w, r.Body, 1<<20)
	if err := json.NewDecoder(r.Body).Decode(&input); err != nil {
		writeError(w, http.StatusBadRequest, "неверный JSON")
		return
	}
	if strings.TrimSpace(input.Text) == "" {
		writeError(w, http.StatusBadRequest, "text обязателен")
		return
	}

	s.mu.Lock()
	note := Note{ID: s.next, Text: input.Text}
	s.notes[note.ID] = note
	s.next++
	s.mu.Unlock()

	writeJSON(w, http.StatusCreated, note)
}

func (s *server) show(w http.ResponseWriter, r *http.Request) {
	id, err := strconv.Atoi(r.PathValue("id"))
	if err != nil {
		writeError(w, http.StatusBadRequest, "id должен быть числом")
		return
	}
	s.mu.RLock()
	note, ok := s.notes[id]
	s.mu.RUnlock()
	if !ok {
		writeError(w, http.StatusNotFound, "заметка не найдена")
		return
	}
	writeJSON(w, http.StatusOK, note)
}

func writeError(w http.ResponseWriter, status int, message string) {
	writeJSON(w, status, map[string]string{"error": message})
}

func writeJSON(w http.ResponseWriter, status int, body any) {
	w.Header().Set("Content-Type", "application/json")
	w.WriteHeader(status)
	json.NewEncoder(w).Encode(body)
}
