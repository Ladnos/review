import time
from collections.abc import Callable


class RateLimitExceeded(Exception):
    pass


def rate_limit(max_calls: int, period: float, clock: Callable[[], float] = time.monotonic):
    raise NotImplementedError
