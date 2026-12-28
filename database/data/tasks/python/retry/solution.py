import time
from collections.abc import Callable
from functools import wraps


def retry(attempts: int = 3, base_delay: float = 0.5,
          exceptions: tuple[type[Exception], ...] = (Exception,),
          sleep: Callable[[float], None] = time.sleep):
    def decorator(func):
        @wraps(func)
        def wrapper(*args, **kwargs):
            for attempt in range(1, attempts + 1):
                try:
                    return func(*args, **kwargs)
                except exceptions:
                    if attempt == attempts:
                        raise
                    sleep(base_delay * 2 ** (attempt - 1))
        return wrapper
    return decorator
