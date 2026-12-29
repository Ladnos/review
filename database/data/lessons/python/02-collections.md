# Коллекции: list, dict, set и модуль collections

Половина задач на собеседовании решается правильным выбором структуры.

## Сложность операций

| Операция | list | dict / set |
|---|---|---|
| Доступ по индексу или ключу | O(1) | O(1) в среднем |
| `x in ...` | O(n) | O(1) в среднем |
| Добавить в конец | O(1) амортизированно | O(1) в среднем |
| Вставить или удалить в начале | O(n) | — |

Если внутри цикла есть `x in список`, получается O(n²). Замена на `set` часто и есть весь ответ.

```python
nums = [2, 7, 11, 15]
seen = {}
for i, n in enumerate(nums):
    if 9 - n in seen:
        print(seen[9 - n], i)  # → 0 1
    seen[n] = i
```

Это «две суммы» за O(n): словарь помнит уже увиденные числа.

| Тип | Порядок | Можно менять | Когда |
| --- | --- | --- | --- |
| `list` | да | да | последовательность |
| `tuple` | да | нет | запись из нескольких полей, ключ словаря |
| `set` | нет | да | уникальные значения, проверка «есть ли» |
| `dict` | порядок вставки | да | поиск по ключу |

## Полезные приёмы

```python
d = {"b": 2, "a": 1}
print(d.get("x"), d.get("x", 0))  # → None 0
print(sorted(d), sorted(d.items(), key=lambda kv: kv[1]))  # → ['a', 'b'] [('a', 1), ('b', 2)]
print({1, 2, 3} & {2, 3, 4}, {1, 2} | {5})  # → {2, 3} {1, 2, 5}
first, *rest = [1, 2, 3]
print(first, rest)  # → 1 [2, 3]
```

`dict` помнит порядок вставки (гарантировано с 3.7). `set` порядка не обещает.

## collections

```python
from collections import Counter, defaultdict, deque

print(Counter("abracadabra").most_common(2))  # → [('a', 5), ('b', 2)]

groups = defaultdict(list)
for word in ["ау", "кот", "да"]:
    groups[len(word)].append(word)
print(dict(groups))  # → {2: ['ау', 'да'], 3: ['кот']}

q = deque([1, 2, 3], maxlen=3)
q.append(4)
print(q)  # → deque([2, 3, 4], maxlen=3)
print(q.popleft(), list(q))  # → 2 [3, 4]
```

`deque` добавляет и удаляет с обоих концов за O(1). Обычный `list.pop(0)` сдвигает все элементы.

## Ключ словаря

Ключ должен быть **хешируемым**: строка, число, кортеж из таких значений. Список ключом быть не может, потому что его можно изменить.

## Проверь себя

1. Почему `x in set` быстрее, чем `x in list`?
2. Когда нужен `tuple`, а не `list`?
3. Что произойдёт, если удалять ключи словаря во время обхода? (`RuntimeError`.)

## Источники

- [Структуры данных](https://docs.python.org/3/tutorial/datastructures.html)
- [collections](https://docs.python.org/3/library/collections.html)
