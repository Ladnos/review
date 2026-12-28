import pytest
from solution import first_unique


@pytest.mark.parametrize("text, expected", [
    ("swiss", "w"), ("aabb", None), ("", None), ("z", "z"), ("привет, привет!", ","),
])
def test_first_unique(text, expected):
    assert first_unique(text) == expected
