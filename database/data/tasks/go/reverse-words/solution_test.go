package task

import "testing"

func TestReverse(t *testing.T) {
	for in, want := range map[string]string{"Привет": "тевирП", "": "", "ab c": "c ba"} {
		if got := Reverse(in); got != want {
			t.Errorf("Reverse(%q) = %q, want %q", in, got, want)
		}
	}
}

func TestReverseWords(t *testing.T) {
	for in, want := range map[string]string{" раз два  три ": "три два раз", "": "", "один": "один"} {
		if got := ReverseWords(in); got != want {
			t.Errorf("ReverseWords(%q) = %q, want %q", in, got, want)
		}
	}
}
