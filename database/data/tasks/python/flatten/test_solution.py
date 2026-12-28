from solution import flatten


def test_nested():
    assert list(flatten([1, [2, (3, [4])], "ab", []])) == [1, 2, 3, 4, "ab"]


def test_is_lazy():
    def source():
        yield [1, 2]
        raise AssertionError("обошли лишнее")

    assert next(flatten(source())) == 1
