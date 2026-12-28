package task

import (
	"slices"
	"testing"
)

func TestCompress(t *testing.T) {
	cases := []struct {
		in   []int
		want string
	}{
		{[]int{1, 4, 5, 2, 3, 9, 8, 11, 0}, "0-5,8-9,11"}, {[]int{3, 1, 1}, "1,3"},
		{nil, ""}, {[]int{7}, "7"}, {[]int{2, 1}, "1-2"},
	}
	for _, c := range cases {
		before := slices.Clone(c.in)
		if got := Compress(c.in); got != c.want {
			t.Errorf("Compress(%v) = %q, want %q", before, got, c.want)
		}
		if !slices.Equal(before, c.in) {
			t.Errorf("входной срез изменён: %v", c.in)
		}
	}
}
