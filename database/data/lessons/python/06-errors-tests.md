# Исключения, логирование, pytest

## Исключения

```python
class PaymentError(Exception):
    pass

def pay(amount):
    try:
        return 100 / amount
    except ZeroDivisionError as e:
        raise PaymentError("пустая сумма") from e
    finally:
        print("закрыли соединение")

try:
    pay(0)
except PaymentError as e:
    print(e, "|", type(e.__cause__).__name__)
# → закрыли соединение
# → пустая сумма | ZeroDivisionError
```

Правила:

1. Ловите **конкретный** класс. Голый `except:` поймает даже `KeyboardInterrupt`.
2. Держите в `try` одну-две строки, иначе непонятно, что упало.
3. `raise ... from e` сохраняет исходную причину. Просто `raise` внутри `except` пробрасывает то же исключение.
4. `return` в `finally` проглатывает исключение. Не делайте так.

Порядок блоков: `try` → `except` (если упало) или `else` (если нет) → `finally` (всегда). В `else` кладут то, что должно идти после удачи, но чьи ошибки этот `except` ловить не должен. В `TaskGroup` ошибок бывает сразу несколько: это `ExceptionGroup`, их ловят через `except*`.

## Логи вместо print

```python
import logging

logger = logging.getLogger(__name__)
try:
    int("x")
except ValueError:
    logger.exception("не разобрали id=%s", 7)
```

`logger.exception` добавит трассировку. Значения передают отдельно, а не через f-строку: сообщение соберётся, только если такой уровень включён.

## pytest

```python
import pytest

def is_even(n):
    return n % 2 == 0

@pytest.mark.parametrize("n, expected", [(2, True), (3, False), (0, True)])
def test_is_even(n, expected):
    assert is_even(n) is expected

@pytest.fixture
def db():
    connection = {"open": True}
    yield connection          # всё до yield — подготовка
    connection["open"] = False  # после — уборка

def test_db(db):
    assert db["open"]

def test_error():
    with pytest.raises(ValueError, match="invalid literal"):
        int("x")
```

Фикстура подставляется по имени параметра. Подменить часть программы на время теста поможет встроенная фикстура `monkeypatch`.

Как часто создавать фикстуру, решает `scope`: на каждый тест, на модуль или на весь запуск. Подменяют имя **там, где его используют**: если в `orders.py` написано `from mailer import send`, заменять надо `orders.send`, а не `mailer.send`. Для заглушек есть `Mock` и `AsyncMock` из `unittest.mock`.

## Проверь себя

1. Что выполнится раньше: `return` из `try` или блок `finally`?
2. Чем `else` в `try` отличается от кода после него? (Он выполняется, только если исключения не было, и его ошибки не ловятся этим `except`.)
3. Что тестировать в первую очередь: вызовы методов или поведение?

## Источники

- [Ошибки и исключения](https://docs.python.org/3/tutorial/errors.html)
- [Фикстуры pytest](https://docs.pytest.org/en/stable/how-to/fixtures.html)
- [logging](https://docs.python.org/3/howto/logging.html)
