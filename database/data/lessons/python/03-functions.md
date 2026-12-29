# Функции, замыкания, декораторы

## Аргументы

```python
def order(item, *extra, qty=1, **options):
    return item, extra, qty, options

print(order("чай", "сахар", qty=2, hot=True))  # → ('чай', ('сахар',), 2, {'hot': True})
```

`*extra` собирает лишние позиционные, `**options` — лишние именованные. Всё, что стоит после `*`, передаётся только по имени: так делают флаги, чтобы вызов читался.

Функция возвращает `None`, если нет `return`.

При **вызове** звёздочки работают наоборот, распаковывают: `order(*["чай"], **{"qty": 2})`. Одинокая `*` в объявлении значит «дальше только по имени», а `/` — «всё слева только по позиции»: `def f(a, /, b, *, c)`.

## Ловушка значения по умолчанию

Значение вычисляется **один раз**, при определении функции. Поэтому `def f(items=[])` копит данные между вызовами. Правильно:

```python
def add(value, items=None):
    items = [] if items is None else items
    items.append(value)
    return items

print(add(1), add(2))  # → [1] [2]
```

## Замыкание

Внутренняя функция помнит переменные внешней. Чтобы **изменить** такую переменную, нужен `nonlocal`.

```python
def counter():
    count = 0
    def step():
        nonlocal count
        count += 1
        return count
    return step

c = counter()
print(c(), c(), counter()())  # → 1 2 1
```

В отличие от PHP не нужно писать `use`: внешние переменные видны сами, и берётся их значение **в момент вызова**.

Отсюда вопрос с подвохом, который задают почти всегда:

```python
funcs = [lambda: i for i in range(3)]
print([f() for f in funcs])  # → [2, 2, 2]
funcs = [lambda i=i: i for i in range(3)]
print([f() for f in funcs])  # → [0, 1, 2]
```

Функция хранит ссылку на **переменную**, а не её значение. К моменту вызова цикл закончен, и `i` равно 2. Значение по умолчанию вычисляется сразу, поэтому `i=i` его запоминает. То же бывает в JavaScript с `var`.

## Декоратор

Декоратор — функция, которая принимает функцию и возвращает новую. `@timer` над `def f` означает `f = timer(f)`.

```python
import functools

def shout(fn):
    @functools.wraps(fn)
    def wrapper(*args, **kwargs):
        return fn(*args, **kwargs).upper()
    return wrapper

@shout
def hello(name):
    return f"привет, {name}"

print(hello("Денис"), hello.__name__)  # → ПРИВЕТ, ДЕНИС hello
```

Без `functools.wraps` имя функции станет `wrapper`: это портит логи и отладку. Декоратор с параметрами — это ещё один уровень: функция, которая возвращает декоратор.

`wraps` копирует имя, описание и сигнатуру. Без него ломаются не только логи: FastAPI и pytest читают сигнатуру функции.

Декоратор с параметром:

```python
from functools import wraps

def repeat(times):
    def decorator(fn):
        @wraps(fn)
        def wrapper(*args, **kwargs):
            return [fn(*args, **kwargs) for _ in range(times)]
        return wrapper
    return decorator

@repeat(2)
def hi():
    return "привет"

print(hi())  # → ['привет', 'привет']
```

Если декораторов несколько, они надеваются **снизу вверх**.

## Проверь себя

1. Напишите по памяти декоратор, который печатает время работы.
2. Почему `wrapper` принимает `*args, **kwargs`?
3. Чем декоратор похож на middleware в Laravel?

## Источники

- [Определение функций](https://docs.python.org/3/tutorial/controlflow.html#more-on-defining-functions)
- [functools](https://docs.python.org/3/library/functools.html)
