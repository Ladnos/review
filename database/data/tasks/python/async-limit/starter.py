from collections.abc import Awaitable, Callable
from typing import Any


async def fetch_all(urls: list[str], fetch: Callable[[str], Awaitable[Any]], limit: int) -> list[Any]:
    raise NotImplementedError
