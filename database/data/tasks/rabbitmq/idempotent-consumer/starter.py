import sqlite3
from collections.abc import Callable


def handle(conn: sqlite3.Connection, message: dict, ack: Callable[[], None], reject: Callable[[], None]) -> None:
    raise NotImplementedError
