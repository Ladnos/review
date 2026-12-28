import asyncio

from solution import fetch_all


def test_order_limit_and_errors():
    active = peak = 0

    async def fetch(url):
        nonlocal active, peak
        active += 1
        peak = max(peak, active)
        await asyncio.sleep(0.01 if url != "a" else 0.03)
        active -= 1
        if url == "bad":
            raise ConnectionError
        return url.upper()

    result = asyncio.run(fetch_all(["a", "b", "bad", "c", "d"], fetch, limit=2))
    assert result == ["A", "B", None, "C", "D"]
    assert peak == 2


def test_empty():
    assert asyncio.run(fetch_all([], None, 3)) == []
