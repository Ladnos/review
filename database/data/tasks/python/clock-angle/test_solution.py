import pytest
from solution import clock_angle


@pytest.mark.parametrize("h, m, angle", [
    (3, 0, 90), (12, 30, 165), (0, 0, 0), (9, 0, 90), (15, 0, 90), (6, 0, 180), (1, 5, 2.5),
])
def test_angle(h, m, angle):
    assert clock_angle(h, m) == angle


@pytest.mark.parametrize("h, m", [(24, 0), (-1, 0), (10, 60)])
def test_invalid(h, m):
    with pytest.raises(ValueError):
        clock_angle(h, m)
