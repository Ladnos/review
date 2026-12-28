package task

type Client struct{}

func (c *Client) Messages() <-chan string { panic("todo") }

type Hub struct{}

func NewHub(buffer int) *Hub            { panic("todo") }
func (h *Hub) Subscribe() *Client       { panic("todo") }
func (h *Hub) Unsubscribe(c *Client)    { panic("todo") }
func (h *Hub) Broadcast(message string) { panic("todo") }
func (h *Hub) Count() int               { panic("todo") }
