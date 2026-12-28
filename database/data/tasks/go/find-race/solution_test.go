package task

import "testing"

func TestMaxEven(t *testing.T) {
	cases := []struct {
		in   []int
		want int
		ok   bool
	}{
		{[]int{1, 8, 3, 6}, 8, true}, {[]int{-4, -2, -1}, -2, true}, {[]int{1, 3}, 0, false}, {nil, 0, false}, {[]int{0}, 0, true},
	}
	for _, c := range cases {
		if got, ok := MaxEven(c.in); got != c.want || ok != c.ok {
			t.Errorf("MaxEven(%v) = %d, %v", c.in, got, ok)
		}
	}
}
