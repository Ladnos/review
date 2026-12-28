# Потоки, процессы, asyncio

## Сначала определите узкое место

- **IO-bound** — ждём сеть, диск, базу. Помогут потоки или asyncio.
- **CPU-bound** — считаем. Помогут процессы.

**GIL** в обычной сборке CPython разрешает выполнять байт-код только одному потоку в момент времени. Во время ожидания сети он освобождается, поэтому для IO потоки полезны, а для вычислений — нет. Есть отдельная сборка без GIL (free-threaded), но обычная по-прежнему с ним.

| | Потоки | Процессы | asyncio |
|---|---|---|---|
| Для чего | IO, обычные библиотеки | вычисления | тысячи соединений |
| Память | общая, нужны блокировки | раздельная | общая, один поток |
| Цена | средняя | высокая | низкая |

## Пул потоков

```python
from concurrent.futures import ThreadPoolExecutor

def fetch(n):
    return n * 10

with ThreadPoolExecutor(max_workers=5) as pool:
    print(list(pool.map(fetch, [1, 2, 3])))  # → [10, 20, 30]
```

`map` сохраняет порядок. Для вычислений замените на `ProcessPoolExecutor`.

## asyncio

`async def` создаёт корутину. Вызов её **не запускает**: нужен `await` или задача.

```python
import asyncio, time

async def call(name, delay):
    await asyncio.sleep(delay)
    return name

async def main():
    start = time.perf_counter()
    result = await asyncio.gather(call("a", 0.1), call("b", 0.1))
    return result, round(time.perf_counter() - start, 1)

print(asyncio.run(main()))  # → (['a', 'b'], 0.1)
```

Два ожидания по 0,1 секунды заняли 0,1, а не 0,2. Пока одна корутина ждёт на `await`, цикл событий выполняет другую.

**Главная ошибка** — обычный `time.sleep` или `requests.get` внутри `async def`. Он останавливает **весь** цикл и все остальные запросы. Варианты: асинхронная библиотека или `await asyncio.to_thread(func)`.

## Ограничение и таймаут

```python
import asyncio

async def main():
    limit = asyncio.Semaphore(2)

    async def job(n):
        async with limit:
            await asyncio.sleep(0.01)
            return n

    print(await asyncio.gather(*(job(n) for n in range(4))))
    try:
        async with asyncio.timeout(0.01):
            await asyncio.sleep(1)
    except TimeoutError:
        print("таймаут")

asyncio.run(main())
# → [0, 1, 2, 3]
# → таймаут
```

`TaskGroup` (3.11+) удобнее `gather`: при ошибке одной задачи остальные отменяются.

## Проверь себя

1. Почему потоки не ускорят хеширование паролей в чистом Python?
2. Нужны ли блокировки в asyncio? (Да, если между чтением и записью общего состояния есть `await`.)
3. Чем отличаются `gather` и `TaskGroup` при ошибке?

## Источники

- [Корутины и задачи](https://docs.python.org/3/library/asyncio-task.html)
- [concurrent.futures](https://docs.python.org/3/library/concurrent.futures.html)
- [Free-threading](https://docs.python.org/3/howto/free-threading-python.html)
