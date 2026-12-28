package task

import "sync"

type Client struct {
	send chan string
}

func (c *Client) Messages() <-chan string { return c.send }

type Hub struct {
	mu      sync.Mutex
	buffer  int
	clients map[*Client]struct{}
}

func NewHub(buffer int) *Hub {
	return &Hub{buffer: buffer, clients: make(map[*Client]struct{})}
}

func (h *Hub) Subscribe() *Client {
	c := &Client{send: make(chan string, h.buffer)}
	h.mu.Lock()
	defer h.mu.Unlock()
	h.clients[c] = struct{}{}
	return c
}

func (h *Hub) Unsubscribe(c *Client) {
	h.mu.Lock()
	defer h.mu.Unlock()
	h.remove(c)
}

func (h *Hub) Broadcast(message string) {
	h.mu.Lock()
	defer h.mu.Unlock()
	for c := range h.clients {
		select {
		case c.send <- message:
		default:
			h.remove(c)
		}
	}
}

func (h *Hub) Count() int {
	h.mu.Lock()
	defer h.mu.Unlock()
	return len(h.clients)
}

// remove вызывается только под блокировкой.
func (h *Hub) remove(c *Client) {
	if _, ok := h.clients[c]; ok {
		delete(h.clients, c)
		close(c.send)
	}
}
