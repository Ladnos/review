import pytest
from solution import sync


class Repo:
    def __init__(self, rows):
        self.rows, self.deleted, self.queries = dict(rows), set(), 0

    def find(self, ids):
        self.queries += 1
        return {i: self.rows[i] for i in ids if i in self.rows}

    def upsert(self, rows):
        assert rows, "пустой upsert"
        self.queries += 1
        self.rows.update({r["id"]: r["name"] for r in rows})

    def mark_deleted_except(self, seen):
        self.deleted = set(self.rows) - set(seen)


def test_sync():
    repo = Repo({1: "a", 2: "b", 3: "c"})
    source = iter([{"id": 1, "name": "a"}, {"id": 2, "name": "B"}, {"id": 4, "name": "d"}])
    assert sync(source, repo, batch_size=2) == {"created": 1, "updated": 1, "unchanged": 1}
    assert repo.rows == {1: "a", 2: "B", 3: "c", 4: "d"}
    assert repo.deleted == {3}


def test_uses_batches():
    repo = Repo({})
    sync(({"id": i, "name": str(i)} for i in range(1000)), repo, batch_size=100)
    assert repo.queries <= 20


def test_failed_source_deletes_nobody():
    repo = Repo({1: "a", 2: "b"})

    def broken():
        yield {"id": 1, "name": "a"}
        raise ConnectionError

    with pytest.raises(ConnectionError):
        sync(broken(), repo, batch_size=1)
    assert repo.deleted == set()
