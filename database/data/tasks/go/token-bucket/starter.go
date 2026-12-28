package task

type Limiter struct{}

func NewLimiter(rate float64, burst int) *Limiter { panic("todo") }

func (l *Limiter) Allow(key string) bool { panic("todo") }
