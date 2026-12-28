import asyncio
from collections.abc import Awaitable, Callable
from typing import Any


async def fetch_all(urls: list[str], fetch: Callable[[str], Awaitable[Any]], limit: int) -> list[Any]:
    semaphore = asyncio.Semaphore(limit)

    async def one(url: str) -> Any:
        async with semaphore:
            try:
                return await fetch(url)
            except Exception:
                return None

    return await asyncio.gather(*(one(url) for url in urls))
