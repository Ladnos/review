from collections import Counter


def first_unique(text: str) -> str | None:
    counts = Counter(text)
    return next((char for char in text if counts[char] == 1), None)
