import sqlite3

import pytest
from solution import handle


@pytest.fixture
def conn():
    db = sqlite3.connect(":memory:")
    db.executescript("""
        CREATE TABLE accounts (id INTEGER PRIMARY KEY, balance INTEGER NOT NULL);
        CREATE TABLE processed_messages (message_id TEXT PRIMARY KEY);
        INSERT INTO accounts VALUES (1, 0);
    """)
    yield db
    db.close()


def run(conn, message):
    log = []

    def ack():
        assert not conn.in_transaction, "ack до коммита"
        log.append("ack")

    handle(conn, message, ack, lambda: log.append("reject"))
    return log


def balance(conn):
    return conn.execute("SELECT balance FROM accounts WHERE id = 1").fetchone()[0]


def test_duplicate_is_applied_once_but_acked(conn):
    message = {"message_id": "m1", "account_id": 1, "amount": 100}
    assert run(conn, message) == ["ack"]
    assert run(conn, message) == ["ack"]
    assert balance(conn) == 100


def test_unknown_account_is_rejected_and_rolled_back(conn):
    assert run(conn, {"message_id": "m2", "account_id": 99, "amount": 5}) == ["reject"]
    assert conn.execute("SELECT count(*) FROM processed_messages").fetchone()[0] == 0


def test_database_error_is_not_acked(conn):
    conn.execute("DROP TABLE accounts")
    log = []
    with pytest.raises(sqlite3.OperationalError):
        handle(conn, {"message_id": "m3", "account_id": 1, "amount": 5},
               lambda: log.append("ack"), lambda: log.append("reject"))
    assert log == []
