package task

import "testing"

func TestIsMonotonic(t *testing.T) {
	cases := []struct {
		in   []int
		want bool
	}{
		{nil, true}, {[]int{1}, true}, {[]int{1, 2, 2, 3}, true}, {[]int{5, 5, 1}, true},
		{[]int{1, 3, 2}, false}, {[]int{2, 2, 1, 3}, false}, {[]int{7, 7, 7}, true},
	}
	for _, c := range cases {
		if got := IsMonotonic(c.in); got != c.want {
			t.Errorf("IsMonotonic(%v) = %v", c.in, got)
		}
	}
}

func TestIsPowerOfTwo(t *testing.T) {
	for n, want := range map[int]bool{1: true, 2: true, 1024: true, 0: false, -8: false, 6: false} {
		if got := IsPowerOfTwo(n); got != want {
			t.Errorf("IsPowerOfTwo(%d) = %v", n, got)
		}
	}
}
