package task

// Recipients возвращает адреса для письма клиенту и для письма менеджеру.
func Recipients(base []string, client, manager string) (forClient, forManager []string) {
	forClient = append(base, client)
	forManager = append(base, manager)
	return forClient, forManager
}
