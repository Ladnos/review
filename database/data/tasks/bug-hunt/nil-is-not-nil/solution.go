package task

type ValidationError struct{ Field string }

func (e *ValidationError) Error() string { return "неверное поле " + e.Field }

type Order struct {
	Phone string
	Total int
}

func Validate(o Order) error {
	if o.Phone == "" {
		return &ValidationError{Field: "phone"}
	}
	if o.Total <= 0 {
		return &ValidationError{Field: "total"}
	}
	return nil
}
