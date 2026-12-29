<?php

return [
    'title' => 'Код-ревью: сборщик отчёта',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 20,
    'source' => 'https://docs.python.org/3/faq/programming.html#why-are-default-values-shared-between-objects',
    'lesson' => 'python/06-errors-tests#Исключения',
    'q' => <<<'MD'
Найдите ошибки и перепишите.

```python
import sqlite3, requests

def collect(user_ids, result=[]):
    db = sqlite3.connect("app.db")
    for id in user_ids:
        row = db.execute(f"SELECT name FROM users WHERE id = {id}").fetchone()
        try:
            r = requests.get("https://api.example.com/score/" + str(id))
            result.append({"name": row[0], "score": r.json()["score"]})
        except:
            pass
    return result
```
MD,
    'hints' => ['Вызовите функцию дважды. Что вернёт второй вызов?', 'Что проглотит голый `except`?', 'Сколько будет ждать `requests.get` без параметров?'],
    'rubric' => [
        ['critical', 'Изменяемое значение по умолчанию общее для всех вызовов'],
        ['critical', 'SQL-инъекция: нужны параметры запроса'],
        ['critical', 'Голый `except: pass` прячет всё, включая `KeyboardInterrupt`'],
        ['critical', 'Нет таймаута: `requests` по умолчанию ждёт бесконечно'],
        ['middle', 'Соединение не закрывается'],
        ['middle', 'Запрос в цикле: N+1 и последовательный HTTP; нужен один `IN` и пул или asyncio'],
        ['middle', 'Не проверяет статус ответа и `row is None`'],
        ['plus', 'Замечает, что `id` затеняет встроенную функцию'],
    ],
    'a' => <<<'MD'
Значение по умолчанию вычисляется один раз при определении функции. Второй вызов вернёт и старые результаты. Правильно: `result=None`, внутри — новый список, а здесь параметр вообще не нужен.

`with sqlite3.connect(...)` **не закрывает** соединение, а только завершает транзакцию. Для закрытия — `contextlib.closing`.

Ловить стоит конкретное `requests.RequestException` и записывать ошибку в лог.
MD,
];
