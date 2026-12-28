package task

import "testing"

func TestMaxDistance(t *testing.T) {
	cases := []struct {
		in   []int
		want int
	}{
		{[]int{1, 0, 0, 0, 1, 0, 1}, 2}, {[]int{1, 0, 0, 0}, 3}, {[]int{0, 1}, 1},
		{[]int{0, 0, 0, 1, 0}, 3}, {[]int{1, 0, 0, 1}, 1}, {[]int{1, 0, 1}, 1},
	}
	for _, c := range cases {
		if got := MaxDistance(c.in); got != c.want {
			t.Errorf("MaxDistance(%v) = %d, want %d", c.in, got, c.want)
		}
	}
}
