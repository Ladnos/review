from concurrent.futures import ThreadPoolExecutor

import pytest
from solution import RateLimitExceeded, rate_limit


def test_sliding_window():
    now = [0.0]

    @rate_limit(max_calls=2, period=10, clock=lambda: now[0])
    def send():
        return "ok"

    assert send() == "ok"
    now[0] = 9
    assert send() == "ok"
    with pytest.raises(RateLimitExceeded):
        send()
    now[0] = 10          # первый вызов вышел из окна, второй ещё внутри
    assert send() == "ok"
    with pytest.raises(RateLimitExceeded):
        send()


def test_functions_have_separate_limits():
    limit = rate_limit(max_calls=1, period=10)
    first, second = limit(lambda: 1), limit(lambda: 2)
    assert (first(), second()) == (1, 2)


def test_thread_safe():
    @rate_limit(max_calls=50, period=60)
    def hit():
        return 1

    def attempt(_):
        try:
            return hit()
        except RateLimitExceeded:
            return 0

    with ThreadPoolExecutor(16) as pool:
        assert sum(pool.map(attempt, range(500))) == 50
