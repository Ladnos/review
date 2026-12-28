import time
from collections.abc import Callable


def retry(attempts: int = 3, base_delay: float = 0.5,
          exceptions: tuple[type[Exception], ...] = (Exception,),
          sleep: Callable[[float], None] = time.sleep):
    raise NotImplementedError
