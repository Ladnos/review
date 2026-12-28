package task

func MaxEven(nums []int) (int, bool) {
	best, found := 0, false
	for _, n := range nums {
		if n%2 == 0 && (!found || n > best) {
			best, found = n, true
		}
	}
	return best, found
}
