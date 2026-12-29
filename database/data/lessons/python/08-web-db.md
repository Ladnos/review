# Python на бэкенде: FastAPI и база

## FastAPI за десять минут

```python
from fastapi import Depends, FastAPI, HTTPException
from pydantic import BaseModel, Field

app = FastAPI()

class OrderIn(BaseModel):
    item: str = Field(min_length=1, max_length=100)
    qty: int = Field(gt=0, le=100)

class OrderOut(OrderIn):
    id: int

ORDERS: dict[int, OrderOut] = {}

def current_user() -> str:
    return "денис"  # в реальности: разбор токена

@app.post("/orders", status_code=201)
def create(order: OrderIn, user: str = Depends(current_user)) -> OrderOut:
    created = OrderOut(id=len(ORDERS) + 1, **order.model_dump())
    ORDERS[created.id] = created
    return created

@app.get("/orders/{order_id}")
def show(order_id: int) -> OrderOut:
    if order_id not in ORDERS:
        raise HTTPException(status_code=404, detail="Заказ не найден")
    return ORDERS[order_id]
```

Запуск: `pip install "fastapi[standard]"`, затем `fastapi dev main.py`. Документация появится на `/docs`.

Что узнать после Laravel:

- модель Pydantic — это Form Request: неверное тело даёт `422`;
- `Depends` — внедрение зависимостей в обработчик;
- тип возврата — это API Resource: лишние поля не уйдут в ответ.

## def или async def

Обычный `def` FastAPI выполняет в пуле потоков, `async def` — прямо в цикле событий. Синхронный драйвер базы внутри `async def` остановит весь сервер. Не уверены — пишите `def`.

## Depends

`Depends(func)` говорит: вызови функцию и подставь результат. Её собственные параметры тоже берутся из запроса или других зависимостей, получается дерево.

```python
def get_db():
    session = SessionLocal()
    try:
        yield session
    finally:
        session.close()

Db = Annotated[Session, Depends(get_db)]
```

- После `yield` — уборка, она выполнится и при ошибке.
- В пределах запроса функция вызывается **один раз**, даже если результат нужен в трёх местах.
- В тестах её подменяют: `app.dependency_overrides[get_db] = fake_db`.

В контейнере Laravel объект может жить весь процесс, а зависимость FastAPI живёт один запрос. Общие объекты создают в `lifespan`.

## База данных

```python
import sqlite3
from contextlib import closing

with closing(sqlite3.connect(":memory:")) as db:
    db.execute("CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)")
    with db:  # транзакция: commit или rollback
        db.executemany("INSERT INTO users (name) VALUES (?)", [("Аня",), ("О'Нил",)])
    print(db.execute("SELECT name FROM users WHERE id = ?", (2,)).fetchone())  # → ("О'Нил",)
```

Значения передают **только** параметрами. f-строка в SQL — это инъекция. Обратите внимание: `with db` завершает транзакцию, но не закрывает соединение.

В больших проектах используют SQLAlchemy и миграции Alembic. N+1 там такой же, как в Eloquent; вместо `with()` — `selectinload()`.

## Проверь себя

1. Что вернёт `POST /orders` с `qty: 0`?
2. Чем WSGI отличается от ASGI? (ASGI асинхронный и умеет WebSocket.)
3. Где в этом коде потеряются данные при двух процессах сервера?

## Источники

- [FastAPI: первые шаги](https://fastapi.tiangolo.com/tutorial/first-steps/)
- [FastAPI: async и def](https://fastapi.tiangolo.com/async/)
- [sqlite3](https://docs.python.org/3/library/sqlite3.html)
- [FastAPI: зависимости](https://fastapi.tiangolo.com/tutorial/dependencies/)
