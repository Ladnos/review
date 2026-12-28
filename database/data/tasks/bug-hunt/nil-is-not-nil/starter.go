package task

type ValidationError struct{ Field string }

func (e *ValidationError) Error() string { return "неверное поле " + e.Field }

type Order struct {
	Phone string
	Total int
}

func Validate(o Order) error {
	var problem *ValidationError
	if o.Phone == "" {
		problem = &ValidationError{Field: "phone"}
	} else if o.Total <= 0 {
		problem = &ValidationError{Field: "total"}
	}
	return problem
}
