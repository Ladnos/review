package task

import "slices"

// Recipients возвращает адреса для письма клиенту и для письма менеджеру.
func Recipients(base []string, client, manager string) (forClient, forManager []string) {
	forClient = slices.Concat(base, []string{client})
	forManager = slices.Concat(base, []string{manager})
	return forClient, forManager
}
