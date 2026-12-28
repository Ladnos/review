package task

func MaxDistance(seats []int) int {
	best, last := 0, -1
	for i, seat := range seats {
		if seat == 0 {
			continue
		}
		if last == -1 {
			best = i
		} else {
			best = max(best, (i-last)/2)
		}
		last = i
	}
	return max(best, len(seats)-1-last)
}
