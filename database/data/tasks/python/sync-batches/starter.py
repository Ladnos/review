from collections.abc import Iterable


def sync(source: Iterable[dict], repo, batch_size: int = 500) -> dict[str, int]:
    raise NotImplementedError
