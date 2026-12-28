import heapq
from collections import Counter
from collections.abc import Iterable


def top_urls(lines: Iterable[str], n: int = 10) -> list[tuple[str, int]]:
    counts: Counter[str] = Counter()
    for line in lines:
        parts = line.split()
        if len(parts) != 4:
            continue
        counts[parts[2].partition("?")[0]] += 1
    return heapq.nsmallest(n, counts.items(), key=lambda pair: (-pair[1], pair[0]))
