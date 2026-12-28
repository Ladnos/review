package task

import "time"

type Cache[K comparable, V any] struct{}

func NewCache[K comparable, V any](ttl time.Duration) *Cache[K, V] { panic("todo") }

func (c *Cache[K, V]) Set(key K, value V)  { panic("todo") }
func (c *Cache[K, V]) Get(key K) (V, bool) { panic("todo") }
func (c *Cache[K, V]) Len() int            { panic("todo") }
func (c *Cache[K, V]) Close()              { panic("todo") }
