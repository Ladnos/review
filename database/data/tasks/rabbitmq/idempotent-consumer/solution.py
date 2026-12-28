import sqlite3
from collections.abc import Callable


class AccountNotFound(Exception):
    pass


def handle(conn: sqlite3.Connection, message: dict, ack: Callable[[], None], reject: Callable[[], None]) -> None:
    try:
        with conn:
            inserted = conn.execute(
                "INSERT INTO processed_messages (message_id) VALUES (?) ON CONFLICT DO NOTHING",
                (message["message_id"],),
            ).rowcount
            if inserted:
                updated = conn.execute(
                    "UPDATE accounts SET balance = balance + ? WHERE id = ?",
                    (message["amount"], message["account_id"]),
                ).rowcount
                if not updated:
                    raise AccountNotFound(message["account_id"])
    except AccountNotFound:
        reject()
        return
    ack()
