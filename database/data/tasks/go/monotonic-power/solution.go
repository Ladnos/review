package task

func IsMonotonic(nums []int) bool {
	up, down := true, true
	for i := 1; i < len(nums); i++ {
		if nums[i] < nums[i-1] {
			up = false
		}
		if nums[i] > nums[i-1] {
			down = false
		}
	}
	return up || down
}

func IsPowerOfTwo(n int) bool {
	return n > 0 && n&(n-1) == 0
}
