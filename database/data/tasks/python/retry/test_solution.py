import pytest
from solution import retry


def make(failures, error, **options):
    calls, pauses = [], []

    @retry(sleep=pauses.append, **options)
    def job(x):
        """doc"""
        calls.append(x)
        if len(calls) <= failures:
            raise error
        return x * 2

    return job, calls, pauses


def test_succeeds_after_failures():
    job, calls, pauses = make(2, ConnectionError(), attempts=3, base_delay=0.5)
    assert job(5) == 10
    assert calls == [5, 5, 5]
    assert pauses == [0.5, 1.0]


def test_reraises_after_last_attempt():
    job, calls, pauses = make(9, ConnectionError("down"), attempts=3, base_delay=1)
    with pytest.raises(ConnectionError, match="down"):
        job(1)
    assert len(calls) == 3
    assert pauses == [1, 2]


def test_other_exceptions_are_not_retried():
    job, calls, _ = make(9, ValueError(), attempts=3, exceptions=(ConnectionError,))
    with pytest.raises(ValueError):
        job(1)
    assert len(calls) == 1


def test_keeps_metadata():
    job, _, _ = make(0, None)
    assert (job.__name__, job.__doc__) == ("job", "doc")
