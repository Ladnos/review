import pytest
from solution import merge


@pytest.mark.parametrize("data, expected", [
    ([(9, 11), (13, 15), (10, 12)], [(9, 12), (13, 15)]),
    ([(1, 2), (2, 3)], [(1, 3)]),
    ([(1, 10), (2, 3)], [(1, 10)]),
    ([], []),
])
def test_merge(data, expected):
    assert merge(data) == expected


def test_does_not_mutate_input():
    data = [(5, 6), (1, 2)]
    merge(data)
    assert data == [(5, 6), (1, 2)]
