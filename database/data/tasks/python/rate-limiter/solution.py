import time
from collections import deque
from collections.abc import Callable
from functools import wraps
from threading import Lock


class RateLimitExceeded(Exception):
    pass


def rate_limit(max_calls: int, period: float, clock: Callable[[], float] = time.monotonic):
    def decorator(func):
        calls: deque[float] = deque()
        lock = Lock()

        @wraps(func)
        def wrapper(*args, **kwargs):
            with lock:
                now = clock()
                while calls and now - calls[0] >= period:
                    calls.popleft()
                if len(calls) >= max_calls:
                    raise RateLimitExceeded(func.__name__)
                calls.append(now)
            return func(*args, **kwargs)
        return wrapper
    return decorator
