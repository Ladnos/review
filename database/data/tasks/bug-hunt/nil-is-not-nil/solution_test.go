package task

import (
	"errors"
	"testing"
)

func TestValidOrderHasNoError(t *testing.T) {
	if err := Validate(Order{Phone: "+7", Total: 100}); err != nil {
		t.Fatalf("ожидался nil, получено %#v", err)
	}
}

func TestInvalidOrderNamesTheField(t *testing.T) {
	var problem *ValidationError
	if err := Validate(Order{Phone: "+7"}); !errors.As(err, &problem) || problem.Field != "total" {
		t.Fatalf("ожидалась ошибка в поле total, получено %v", err)
	}
}
