# Классы, dataclass, Protocol

## Основа

```python
class Account:
    bank = "Ромашка"  # общий для всех объектов

    def __init__(self, owner, balance=0):
        self.owner = owner
        self._balance = balance

    @property
    def balance(self):
        return self._balance

    @classmethod
    def empty(cls, owner):
        return cls(owner)

    def __repr__(self):
        return f"Account({self.owner!r}, {self._balance})"

a = Account.empty("Денис")
print(a, a.balance, a.bank)  # → Account('Денис', 0) 0 Ромашка
```

- `self` пишется явно, это как `$this`.
- `private` нет. `_name` — договорённость «не трогай снаружи».
- `@property` вызывается без скобок.
- `@classmethod` получает класс, `@staticmethod` — ничего.

**Ловушка:** список в теле класса общий для всех объектов. Создавайте его в `__init__`.

## Магические методы

`__repr__` — вид для отладки, `__eq__` — сравнение, `__len__` — `len(x)`, `__getitem__` — `x[i]`, `__enter__` и `__exit__` — `with`.

Если определить `__eq__` без `__hash__`, объект перестанет быть ключом словаря: равные объекты обязаны иметь равный хеш.

## Множественное наследование и MRO

У класса может быть несколько родителей. В каком порядке искать метод, говорит **MRO**: сначала сам класс, потом родители слева направо, общий предок — последним.

```python
class Base:
    def hi(self): return ["Base"]
class A(Base):
    def hi(self): return ["A"] + super().hi()
class B(Base):
    def hi(self): return ["B"] + super().hi()
class C(A, B):
    pass

print(C().hi())  # → ['A', 'B', 'Base']
```

`super()` зовёт **следующий класс в MRO**, а не обязательно своего родителя: `A` вызвал `B`, хотя о нём не знает. Поэтому `Base` сработал один раз. На этом держатся миксины, в Python они заменяют трейты PHP.

## dataclass

Сам создаёт `__init__`, `__repr__` и `__eq__`.

```python
from dataclasses import dataclass, field

@dataclass(frozen=True, slots=True)
class Order:
    id: int
    tags: list[str] = field(default_factory=list)

print(Order(1) == Order(1), Order(2, ["vip"]))  # → True Order(id=2, tags=['vip'])
```

`frozen=True` — аналог `readonly class`. Изменяемое значение по умолчанию задают через `default_factory`: `tags: list = []` dataclass запретит. Типы при этом **не проверяются** во время работы, для проверки входных данных берут Pydantic.

**dataclass или Pydantic.** `Order("сто")` в dataclass создастся без ошибки. Модель Pydantic проверит и приведёт данные: `"5"` станет `5`, а неверное значение даст `ValidationError` со списком полей. Поэтому Pydantic ставят **на границе**: тело запроса, настройки, сообщение из очереди. Внутри программы, где данные уже проверены, хватает dataclass.

## Protocol: утиная типизация с подсказками

```python
from typing import Protocol

class Sender(Protocol):
    def send(self, text: str) -> bool: ...

class Sms:
    def send(self, text: str) -> bool:
        return len(text) < 70

def notify(sender: Sender) -> str:
    return "ок" if sender.send("привет") else "ошибка"

print(notify(Sms()))  # → ок
```

`Sms` ничего не наследует: достаточно подходящего метода. В Go интерфейсы устроены так же, в PHP нужен явный `implements`.

## Кто проверяет типы

Интерпретатор аннотации **не проверяет**: `def f(x: int)` спокойно примет строку. Их читают отдельные инструменты, `mypy` и `pyright`, их ставят в CI. Ещё типами пользуются библиотеки: Pydantic и FastAPI. В PHP наоборот: типы проверяет сам движок во время работы.

Современная запись: `list[int]`, `dict[str, int]`, `int | None`, дженерик `def first[T](items: list[T]) -> T`.

## Проверь себя

1. Чем атрибут класса отличается от атрибута объекта?
2. Что даёт `super().__init__()` и когда он обязателен?
3. Зачем `slots=True`? (Меньше памяти, нельзя добавить случайный атрибут.)

## Источники

- [Классы](https://docs.python.org/3/tutorial/classes.html)
- [dataclasses](https://docs.python.org/3/library/dataclasses.html)
- [Protocol](https://docs.python.org/3/library/typing.html#typing.Protocol)
- [MRO](https://docs.python.org/3/howto/mro.html)
