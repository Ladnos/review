package task

import (
	"slices"
	"testing"
)

func TestListsAreIndependent(t *testing.T) {
	base := make([]string, 0, 10)
	base = append(base, "audit@shop.test", "archive@shop.test")

	client, manager := Recipients(base, "client@mail.test", "boss@shop.test")

	if want := []string{"audit@shop.test", "archive@shop.test", "client@mail.test"}; !slices.Equal(client, want) {
		t.Errorf("клиент: %v, ожидалось %v", client, want)
	}
	if want := []string{"audit@shop.test", "archive@shop.test", "boss@shop.test"}; !slices.Equal(manager, want) {
		t.Errorf("менеджер: %v, ожидалось %v", manager, want)
	}
}
