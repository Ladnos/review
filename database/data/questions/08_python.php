<?php

return [
    'slug' => 'python',
    'name' => 'Python',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Какие типы в Python изменяемые, а какие нет? Почему это важно?',
            'source' => 'https://docs.python.org/3/reference/datamodel.html',
            'lesson' => 'python/01-start#Главное отличие от PHP: переменная — это имя',
            'a' => <<<'MD'
**Неизменяемые:** `int`, `float`, `bool`, `str`, `bytes`, `tuple`, `frozenset`, `None`.
**Изменяемые:** `list`, `dict`, `set`, `bytearray` и обычные объекты классов.

Переменная в Python — это имя, которое **ссылается** на объект. Присваивание не копирует объект:

```python
a = [1, 2]
b = a
b.append(3)
print(a)  # → [1, 2, 3]
s = "abc"
t = s.upper()
print(s, t)  # → abc ABC
```

Почему важно:
- ключом `dict` и элементом `set` может быть только **хешируемый** объект (на практике — неизменяемый; кортеж со списком внутри не подойдёт);
- изменяемый аргумент, изменённый внутри функции, изменится и снаружи;
- «неизменяемость» кортежа поверхностная: список внутри кортежа менять можно.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Чем == отличается от is в Python?',
            'source' => 'https://docs.python.org/3/reference/expressions.html#is-not',
            'lesson' => 'python/01-start#Главное отличие от PHP: переменная — это имя',
            'a' => <<<'MD'
`==` сравнивает **значения** (вызывает `__eq__`), `is` проверяет, что это **один и тот же объект** в памяти.

```python
a = [1, 2]
b = [1, 2]
print(a == b)  # → True
print(a is b)  # → False
```

`is` используют для синглтонов: `x is None`, `x is True`. Сравнивать числа и строки через `is` нельзя: CPython кеширует маленькие целые (от -5 до 256) и часть строк, поэтому `is` иногда «случайно работает», а на других значениях ломается.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Почему нельзя использовать список как значение аргумента по умолчанию?',
            'source' => 'https://docs.python.org/3/reference/compound_stmts.html#function-definitions',
            'lesson' => 'python/03-functions#Ловушка значения по умолчанию',
            'a' => <<<'MD'
Значения по умолчанию вычисляются **один раз — при определении функции**, а не при каждом вызове. Все вызовы делят один и тот же объект.

```python
def add(item, box=[]):
    box.append(item)
    return box

print(add(1))  # → [1]
print(add(2))  # → [1, 2]
```

Правильно — `None` и создание внутри:

```python
def add(item, box=None):
    if box is None:
        box = []
    box.append(item)
    return box

print(add(1))  # → [1]
print(add(2))  # → [2]
```

В dataclass для этого есть `field(default_factory=list)`. PHP-разработчику эта ловушка непривычна: в PHP массив по умолчанию каждый раз новый.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Чем отличаются list, tuple, set и dict? Какая сложность основных операций?',
            'source' => 'https://docs.python.org/3/faq/design.html#how-are-dictionaries-implemented-in-cpython',
            'lesson' => 'python/02-collections#Сложность операций',
            'a' => <<<'MD'
| Тип | Порядок | Изменяемый | Поиск `x in` | Особенность |
|---|---|---|---|---|
| `list` | да | да | O(n) | динамический массив, доступ по индексу O(1), `append` амортизированно O(1), `insert(0, x)` и `pop(0)` — O(n) |
| `tuple` | да | нет | O(n) | хешируемый, если хешируемы элементы; подходит как ключ словаря |
| `set` | нет | да | O(1) в среднем | только уникальные элементы, операции `&`, `\|`, `-` |
| `dict` | порядок вставки (гарантирован с 3.7) | да | O(1) в среднем | хеш-таблица ключ → значение |

Практика: если много раз проверяете «есть ли элемент», превратите список в `set`. Если нужна очередь с обоих концов — `collections.deque`, у него добавление и удаление с краёв O(1).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое итератор, итерируемый объект и генератор? Чем они отличаются?',
            'source' => 'https://docs.python.org/3/glossary.html#term-iterator',
            'lesson' => 'python/04-iterators#Протокол',
            'origin' => ['Tproger: задания с собеседования на Middle backend (Python)', 'https://tproger.ru/articles/zadanija-s-sobesedovanija-na-poziciju-middle-backend-razrabotchika-s-primerami-na-python/'],
            'a' => <<<'MD'
- **Итерируемый объект (iterable)** умеет отдать итератор: у него есть `__iter__`. Примеры: `list`, `str`, `dict`, файл.
- **Итератор** хранит позицию: у него есть `__next__` (следующее значение или `StopIteration`) и `__iter__`, который возвращает его самого. Проходится **один раз**.
- **Генератор** — самый простой способ сделать итератор: функция с `yield`. При вызове она не выполняется, а возвращает объект-генератор; код идёт до очередного `yield` и «замирает», сохраняя локальные переменные.
- **Генераторное выражение** — `(x * x for x in data)`: то же самое в одну строку.

```python
def countdown(n):
    while n > 0:
        yield n
        n -= 1

g = countdown(3)
print(next(g))   # → 3
print(list(g))   # → [2, 1]
print(list(g))   # → []
```

Когда использовать: большие файлы и выборки, бесконечные последовательности, конвейеры обработки. Память — O(1) вместо O(n). Минусы: нельзя взять по индексу, узнать длину и пройти второй раз.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают декораторы? Зачем нужен functools.wraps?',
            'source' => 'https://docs.python.org/3/library/functools.html#functools.wraps',
            'lesson' => 'python/03-functions#Декоратор',
            'a' => <<<'MD'
Декоратор — функция, которая принимает функцию и возвращает другую функцию (обычно обёртку). Запись `@timer` над `def f` — это `f = timer(f)`.

```python
from functools import wraps

def log(prefix):                 # декоратор с параметром: ещё один уровень вложенности
    def decorator(func):
        @wraps(func)
        def wrapper(*args, **kwargs):
            print(prefix, func.__name__, args)
            return func(*args, **kwargs)
        return wrapper
    return decorator

@log("call:")
def add(a, b):
    """Складывает числа."""
    return a + b

print(add(2, 3))
# → call: add (2, 3)
# → 5
print(add.__name__, add.__doc__)  # → add Складывает числа.
```

`@wraps` копирует имя, docstring и сигнатуру исходной функции. Без него `add.__name__` был бы `wrapper`: ломаются логи, документация и фреймворки, которые смотрят на сигнатуру (FastAPI, pytest).

Если декораторов несколько, применяются они **снизу вверх**. Типичные применения: кеш (`functools.lru_cache`), ретраи, замер времени, проверка прав, транзакции.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое контекстный менеджер и как написать свой?',
            'source' => 'https://docs.python.org/3/library/contextlib.html',
            'lesson' => 'python/04-iterators#with',
            'a' => <<<'MD'
Контекстный менеджер гарантирует освобождение ресурса при выходе из блока `with`, **даже если случилось исключение**. Протокол: `__enter__` (результат попадает в `as`) и `__exit__(exc_type, exc, tb)`.

Короткий способ — `contextlib.contextmanager`:

```python
from contextlib import contextmanager

@contextmanager
def transaction():
    print("BEGIN")
    try:
        yield "conn"
    except Exception:
        print("ROLLBACK")
        raise
    else:
        print("COMMIT")

with transaction() as conn:
    print("insert via", conn)
# → BEGIN
# → insert via conn
# → COMMIT
```

Если `__exit__` вернёт `True`, исключение будет **подавлено** — делать так без причины не стоит. Для асинхронных ресурсов есть `async with` (`__aenter__` / `__aexit__`). Применения: файлы, транзакции, блокировки, временная подмена настроек в тестах.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое GIL и как он влияет на многопоточность?',
            'source' => 'https://docs.python.org/3/howto/free-threading-python.html',
            'lesson' => 'python/07-concurrency#Сначала определите узкое место',
            'a' => <<<'MD'
**GIL (Global Interpreter Lock)** — глобальная блокировка CPython: в каждый момент байткод Python выполняет **только один поток** процесса.

Следствия:
- **CPU-нагрузка** (расчёты на чистом Python) от потоков не ускоряется. Решение — `multiprocessing` / `ProcessPoolExecutor`, нативные библиотеки (NumPy отпускает GIL), вынос на другой язык.
- **I/O-нагрузка** (сеть, диск, БД) ускоряется: на время ожидания поток отпускает GIL. Подходят `threading`, `ThreadPoolExecutor` или `asyncio`.

**GIL не делает ваш код потокобезопасным:** `counter += 1` — это несколько шагов (прочитать, сложить, записать), и между ними поток может переключиться. Нужен `threading.Lock`.

Актуально: существует отдельная сборка CPython **без GIL** (free-threading): в 3.13 экспериментальная, с 3.14 официально поддерживается, но обычная сборка по-прежнему с GIL.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает asyncio? Чем корутина отличается от потока?',
            'source' => 'https://docs.python.org/3/library/asyncio-task.html',
            'lesson' => 'python/07-concurrency#asyncio',
            'a' => <<<'MD'
`asyncio` — **кооперативная** многозадачность в одном потоке. Цикл событий (event loop) выполняет корутину, пока она не дойдёт до `await` операции, которой нужно ждать; тогда управление получает другая корутина.

Отличие от потоков: потоки переключает ОС в любой момент, корутины переключаются **только на `await`**. Они легче (можно держать десятки тысяч соединений), но одна блокирующая операция останавливает всех.

```python
import asyncio

async def fetch(name, delay):
    await asyncio.sleep(delay)   # имитация сети
    return name

async def main():
    # три запроса идут одновременно: ~0.02 с, а не 0.04 с
    return await asyncio.gather(fetch("a", 0.02), fetch("b", 0.01), fetch("c", 0.01))

print(asyncio.run(main()))  # → ['a', 'b', 'c']
```

`gather` возвращает результаты **в порядке аргументов**, а не завершения.

Частые ошибки:
- `time.sleep()` или `requests.get()` внутри `async def` блокируют весь цикл. Нужны `asyncio.sleep`, `httpx.AsyncClient`, а для синхронного кода — `await asyncio.to_thread(func)`;
- забыли `await`: корутина не выполнится, будет предупреждение `was never awaited`;
- `create_task` без сохранения ссылки: задачу может убрать сборщик мусора. С 3.11 удобнее `asyncio.TaskGroup`: он дождётся всех и отменит остальные при ошибке.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Когда выбирать threading, multiprocessing, а когда asyncio?',
            'source' => 'https://docs.python.org/3/library/concurrent.futures.html',
            'lesson' => 'python/07-concurrency#Сначала определите узкое место',
            'a' => <<<'MD'
Сначала определите, во что упирается задача.

| Задача | Выбор | Почему |
|---|---|---|
| Много сетевых ожиданий, есть async-библиотеки | `asyncio` | тысячи соединений в одном потоке |
| I/O, но библиотеки синхронные | потоки (`ThreadPoolExecutor`) | GIL отпускается на время ожидания |
| Тяжёлые вычисления на Python | процессы (`ProcessPoolExecutor`) | у каждого процесса свой GIL |

Цена процессов: больше памяти, данные между ними сериализуются через `pickle`. Цена потоков: гонки и блокировки. Цена asyncio: «заразность» — async-код вызывают из async-кода, и нужны async-версии драйверов.

В вебе часто комбинируют: FastAPI на asyncio, несколько процессов-воркеров Uvicorn, а тяжёлое уходит в очередь (Celery + RabbitMQ).
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как Python управляет памятью?',
            'source' => 'https://docs.python.org/3/library/gc.html',
            'lesson' => 'python/01-start#Как Python освобождает память',
            'a' => <<<'MD'
Как и PHP, CPython использует **подсчёт ссылок**: когда счётчик объекта становится нулевым, память освобождается сразу. Для **циклических ссылок** (`a.b = b; b.a = a`) работает отдельный сборщик мусора — модуль `gc`, он разбит на поколения.

Практика:
- утечки в долгоживущих процессах чаще всего — это бесконечно растущие глобальные словари и кеши без ограничения (`lru_cache(maxsize=None)`, свой `dict`);
- `weakref` позволяет ссылаться на объект, не удерживая его;
- `__slots__` убирает `__dict__` у экземпляров: экономит память, если объектов очень много;
- искать утечки помогает `tracemalloc`.

`del x` удаляет **имя**, а не объект: объект исчезнет, когда на него не останется ссылок.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое *args и **kwargs?',
            'source' => 'https://docs.python.org/3/tutorial/controlflow.html#more-on-defining-functions',
            'lesson' => 'python/03-functions#Аргументы',
            'a' => <<<'MD'
`*args` собирает лишние **позиционные** аргументы в кортеж, `**kwargs` — лишние **именованные** в словарь. При вызове те же символы, наоборот, распаковывают.

```python
def show(first, *args, sep="-", **kwargs):
    print(first, args, sep, kwargs)

show(1, 2, 3, sep="+", debug=True)  # → 1 (2, 3) + {'debug': True}

params = {"sep": "/", "x": 1}
show(*[10, 20], **params)  # → 10 (20,) / {'x': 1}
```

Всё, что объявлено после `*args` (или после одинокой `*`), можно передать **только по имени**. Одинокий `/` означает «всё слева — только позиционно»: `def f(a, /, b, *, c)`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое MRO и как работает super() при множественном наследовании?',
            'source' => 'https://docs.python.org/3/howto/mro.html',
            'lesson' => 'python/05-classes#Множественное наследование и MRO',
            'a' => <<<'MD'
**MRO (Method Resolution Order)** — порядок, в котором Python ищет метод по классам. Строится алгоритмом C3: сначала потомки, потом родители, порядок родителей сохраняется.

`super()` вызывает **следующий класс в MRO**, а не обязательно непосредственного родителя:

```python
class Base:
    def hi(self): return ["Base"]
class A(Base):
    def hi(self): return ["A"] + super().hi()
class B(Base):
    def hi(self): return ["B"] + super().hi()
class C(A, B):
    def hi(self): return ["C"] + super().hi()

print(C().hi())  # → ['C', 'A', 'B', 'Base']
print([k.__name__ for k in C.__mro__])  # → ['C', 'A', 'B', 'Base', 'object']
```

Обратите внимание: `super()` внутри `A` вызвал `B`, хотя `A` о нём не знает. Благодаря этому работают миксины, и `Base.hi` в «ромбе» вызывается один раз. Вместо трейтов PHP в Python используют множественное наследование от миксинов.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое dataclass и Pydantic-модель? Чем они отличаются?',
            'source' => 'https://docs.python.org/3/library/dataclasses.html',
            'lesson' => 'python/05-classes#dataclass',
            'a' => <<<'MD'
**`@dataclass`** (стандартная библиотека) генерирует `__init__`, `__repr__`, `__eq__` по аннотациям. Типы **не проверяются** во время выполнения:

```python
from dataclasses import dataclass

@dataclass(frozen=True, slots=True)
class Money:
    amount: int
    currency: str = "RUB"

print(Money(100) == Money(100))  # → True
print(Money("сто"))  # → Money(amount='сто', currency='RUB')
```

**Pydantic** `BaseModel` **валидирует и приводит** данные при создании: `"5"` станет `5`, а неверное значение даст `ValidationError` с описанием полей. На нём построены запросы и ответы FastAPI.

Правило: Pydantic — на границе системы (HTTP-запрос, конфиг, сообщение из очереди), dataclass — для внутренних объектов, где данные уже проверены. Аналогия с Laravel: Pydantic-схема — это Form Request плюс DTO.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают аннотации типов в Python? Проверяются ли они при запуске?',
            'source' => 'https://docs.python.org/3/library/typing.html',
            'lesson' => 'python/05-classes#Кто проверяет типы',
            'a' => <<<'MD'
Сам интерпретатор аннотации **не проверяет**: `def f(x: int)` спокойно примет строку. Их проверяют отдельные инструменты (`mypy`, `pyright`) и используют библиотеки (Pydantic, FastAPI).

Современный синтаксис:

```python
from typing import Protocol

class Gateway(Protocol):               # структурный интерфейс: наследоваться не нужно
    def charge(self, amount: int) -> bool: ...

class Stripe:
    def charge(self, amount: int) -> bool:
        return amount > 0

def pay(gateway: Gateway, amounts: list[int], note: str | None = None) -> dict[int, bool]:
    return {a: gateway.charge(a) for a in amounts}

print(pay(Stripe(), [5, 0]))  # → {5: True, 0: False}
```

- `list[int]`, `dict[str, int]` — с 3.9; `int | None` — с 3.10; дженерики `def first[T](xs: list[T]) -> T` — с 3.12.
- `Protocol` — «утиная типизация» под проверкой: похоже на интерфейсы Go, а не PHP.

Отличие от PHP: там типы проверяет сам движок во время выполнения, здесь — инструмент до запуска, поэтому `mypy` ставят в CI.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как устроен FastAPI? Когда писать async def, а когда def?',
            'source' => 'https://fastapi.tiangolo.com/async/',
            'lesson' => 'python/08-web-db#def или async def',
            'a' => <<<'MD'
FastAPI — веб-фреймворк на ASGI (Starlette) с валидацией через Pydantic. По аннотациям он разбирает запрос, проверяет данные (ошибка — `422`), строит OpenAPI-документацию и внедряет зависимости.

```python
from fastapi import Depends, FastAPI, HTTPException
from pydantic import BaseModel, Field

app = FastAPI()

class OrderIn(BaseModel):
    product_id: int
    qty: int = Field(gt=0)

def get_repo(): ...

@app.post("/orders", status_code=201)
async def create_order(data: OrderIn, repo=Depends(get_repo)):
    if not await repo.has_stock(data.product_id, data.qty):
        raise HTTPException(409, "Нет на складе")
    return await repo.create(data)
```

**`async def` или `def`:**
- внутри используете `await` (async-драйвер БД, `httpx.AsyncClient`) — `async def`;
- внутри синхронная блокирующая библиотека — обычный `def`: FastAPI выполнит его в пуле потоков;
- худший вариант — блокирующий вызов внутри `async def`: он остановит весь цикл событий и все запросы воркера.

Аналогии с Laravel: `Depends` — внедрение зависимостей, Pydantic-модель — Form Request, `response_model` — API Resource.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Что такое виртуальное окружение и как управлять зависимостями в Python?',
            'source' => 'https://packaging.python.org/en/latest/tutorials/managing-dependencies/',
            'lesson' => 'python/01-start#Окружение',
            'a' => <<<'MD'
Виртуальное окружение — отдельная папка со своим интерпретатором и пакетами, чтобы зависимости проектов не конфликтовали. В PHP эту роль играет `vendor/` в проекте; в Python пакеты без окружения ставятся глобально.

```bash
python -m venv .venv
source .venv/bin/activate      # Windows: .venv\Scripts\activate
pip install fastapi pytest
```

Описание проекта и зависимостей — `pyproject.toml` (аналог `composer.json`). Точные версии фиксируют lock-файлом: его умеют `uv` и Poetry. Старый способ — `pip freeze > requirements.txt`.

Папку `.venv` в git не коммитят, lock-файл — коммитят.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как тестировать на pytest? Что такое фикстуры и параметризация?',
            'source' => 'https://docs.pytest.org/en/stable/how-to/fixtures.html',
            'lesson' => 'python/06-errors-tests#pytest',
            'a' => <<<'MD'
Тест — функция `test_*` с обычным `assert`; pytest сам покажет, какие значения не сошлись.

- **Фикстура** готовит данные и убирает за собой: тест получает её по имени аргумента, код после `yield` — очистка. `scope` задаёт, как часто она создаётся (`function`, `module`, `session`).
- **Параметризация** прогоняет один тест на многих данных.
- **Подмена:** фикстура `monkeypatch`, `unittest.mock.Mock` / `AsyncMock`.

```python
import pytest

@pytest.fixture
def cart():
    items = []
    yield items
    items.clear()

@pytest.mark.parametrize("price, qty, total", [(10, 2, 20), (5, 0, 0)])
def test_total(cart, price, qty, total):
    cart.extend([price] * qty)
    assert sum(cart) == total

def test_error():
    with pytest.raises(ZeroDivisionError):
        1 / 0
```

Подменяют имя **там, где его используют**, а не где оно объявлено: если `orders.py` сделал `from mailer import send`, патчить нужно `orders.send`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что выведет код: замыкания в цикле (late binding)?',
            'source' => 'https://docs.python.org/3/faq/programming.html#why-do-lambdas-defined-in-a-loop-with-different-values-all-return-the-same-result',
            'lesson' => 'python/03-functions#Замыкание',
            'a' => <<<'MD'
Классический вопрос на понимание замыканий:

```python
funcs = [lambda: i for i in range(3)]
print([f() for f in funcs])  # → [2, 2, 2]
```

Замыкание хранит ссылку на **переменную**, а не её значение в момент создания. К моменту вызова цикл закончился и `i == 2`.

Исправление — зафиксировать значение аргументом по умолчанию или через `functools.partial`:

```python
funcs = [lambda i=i: i for i in range(3)]
print([f() for f in funcs])  # → [0, 1, 2]
```

Та же ловушка есть в JavaScript с `var`; в Go её убрали в версии 1.22.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как в Python работают исключения: try/except/else/finally и цепочка причин?',
            'source' => 'https://docs.python.org/3/tutorial/errors.html',
            'lesson' => 'python/06-errors-tests#Исключения',
            'a' => <<<'MD'
```python
class PaymentError(Exception):
    pass

def charge(amount):
    try:
        rate = 100 / amount
    except ZeroDivisionError as e:
        raise PaymentError("сумма не может быть нулевой") from e
    else:
        print("ok", rate)          # только если исключения не было
    finally:
        print("cleanup")           # всегда

charge(50)
# → ok 2.0
# → cleanup
try:
    charge(0)
except PaymentError as e:
    print(e, "|", type(e.__cause__).__name__)
# → cleanup
# → сумма не может быть нулевой | ZeroDivisionError
```

- `raise ... from e` сохраняет исходную причину: в логах будет полная цепочка.
- Ловите конкретные классы. Голый `except:` перехватит даже `KeyboardInterrupt` и `SystemExit`; если нужно «всё», пишите `except Exception`.
- `return` внутри `finally` молча проглатывает исключение — так не делают.
- В `asyncio.TaskGroup` ошибок может быть несколько сразу: это `ExceptionGroup`, его ловят через `except*`.
MD,
        ],
    ],
];
