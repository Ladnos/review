from collections.abc import Iterable
from itertools import batched


def sync(source: Iterable[dict], repo, batch_size: int = 500) -> dict[str, int]:
    stats = {"created": 0, "updated": 0, "unchanged": 0}
    seen: set[int] = set()

    for batch in batched(source, batch_size):
        existing = repo.find([row["id"] for row in batch])
        changed = []
        for row in batch:
            seen.add(row["id"])
            if row["id"] not in existing:
                stats["created"] += 1
                changed.append(row)
            elif existing[row["id"]] != row["name"]:
                stats["updated"] += 1
                changed.append(row)
            else:
                stats["unchanged"] += 1
        if changed:
            repo.upsert(changed)

    repo.mark_deleted_except(seen)
    return stats
