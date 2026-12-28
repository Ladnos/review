from solution import top_urls


def test_counts_and_skips_broken_lines():
    lines = iter([
        "1.1.1.1 GET /a?page=1 200\n", "1.1.1.1 GET /a?page=2 200\n",
        "мусор\n", "\n", "2.2.2.2 GET /b 500\n",
    ])
    assert top_urls(lines, 5) == [("/a", 2), ("/b", 1)]


def test_ties_are_sorted_and_limited():
    lines = [f"ip GET /{c} 200" for c in "cab"]
    assert top_urls(lines, 2) == [("/a", 1), ("/b", 1)]


def test_works_with_generator():
    assert top_urls((f"ip GET /{i % 3} 200" for i in range(30_000)), 1) == [("/0", 10_000)]
