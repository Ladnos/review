# Итераторы, генераторы, контекстные менеджеры

## Включения

```python
nums = range(6)
print([n * n for n in nums if n % 2])  # → [1, 9, 25]
print({n: n * n for n in range(3)})  # → {0: 0, 1: 1, 2: 4}
print(sum(n * n for n in nums))  # → 55
```

Последнее — генераторное выражение: список в памяти не создаётся.

## Генератор

Функция с `yield` при вызове **не выполняется**, а возвращает генератор. Код идёт до `yield`, отдаёт значение и замирает.

```python
def read(lines):
    print("начал")
    for line in lines:
        yield line.strip()

g = read([" a ", " b "])
print("создан")
print(next(g), list(g), list(g))
# → создан
# → начал
# → a ['b'] []
```

Генератор одноразовый: второй обход пустой. Это любимый вопрос на собеседовании.

Зачем: файл на 10 ГБ обрабатывается построчно, в памяти одна строка. В PHP `yield` работает так же.

## Протокол

- **Iterable** — у чего можно взять итератор (`__iter__`): список, строка, словарь.
- **Iterator** — то, что отдаёт следующий элемент (`__next__`) и в конце бросает `StopIteration`.

`for x in obj` сам вызывает `iter(obj)`, затем `next()`, пока не поймает `StopIteration`.

## with

`with` гарантирует уборку, даже если внутри возникло исключение. Это как `try/finally`, только короче.

```python
from contextlib import contextmanager

@contextmanager
def tag(name):
    print(f"<{name}>")
    try:
        yield
    finally:
        print(f"</{name}>")

with tag("b"):
    print("текст")
# → <b>
# → текст
# → </b>
```

Файлы открывайте только так: `with open(path, encoding="utf-8") as f:`. Без `finally` вокруг `yield` уборка при ошибке не выполнится.

## Проверь себя

1. Чем `[x for x in data]` отличается от `(x for x in data)`?
2. Как прочитать огромный файл пачками по 1000 строк?
3. Когда генератор хуже списка? (Когда данные нужны несколько раз, нужна длина или доступ по индексу.)

## Источники

- [Итераторы и генераторы](https://docs.python.org/3/tutorial/classes.html#iterators)
- [contextlib](https://docs.python.org/3/library/contextlib.html)
