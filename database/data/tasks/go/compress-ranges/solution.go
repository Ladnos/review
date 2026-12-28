package task

import (
	"fmt"
	"slices"
	"strconv"
	"strings"
)

func Compress(nums []int) string {
	sorted := slices.Clone(nums)
	slices.Sort(sorted)
	sorted = slices.Compact(sorted)

	var parts []string
	for start := 0; start < len(sorted); {
		end := start
		for end+1 < len(sorted) && sorted[end+1] == sorted[end]+1 {
			end++
		}
		if start == end {
			parts = append(parts, strconv.Itoa(sorted[start]))
		} else {
			parts = append(parts, fmt.Sprintf("%d-%d", sorted[start], sorted[end]))
		}
		start = end + 1
	}
	return strings.Join(parts, ",")
}
