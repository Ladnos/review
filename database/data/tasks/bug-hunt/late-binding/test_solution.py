from solution import discounts


def test_each_discount_uses_its_own_percent():
    calculators = discounts([10, 20, 30])

    assert [calculators[p](1000) for p in (10, 20, 30)] == [900, 800, 700]
