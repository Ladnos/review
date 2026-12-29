# Flask и выбор фреймворка

Flask — микрофреймворк: маршруты, запрос, ответ. Базу, проверку данных и вход подключают отдельно. Пример проверен на Flask 3.1 и Flask-SQLAlchemy 3.1.

## Приложение

```python
db = SQLAlchemy()
bp = Blueprint("tasks", __name__, url_prefix="/api/tasks")


class Task(db.Model):
    id: Mapped[int] = mapped_column(primary_key=True)
    title: Mapped[str]
    done: Mapped[bool] = mapped_column(default=False)

    def to_dict(self) -> dict:
        return {"id": self.id, "title": self.title, "done": self.done}


@bp.get("/<int:task_id>")
def show(task_id: int):
    return db.get_or_404(Task, task_id).to_dict()


@bp.post("")
def create():
    data = request.get_json()
    title = data.get("title") if isinstance(data, dict) else None
    if not isinstance(title, str) or not title.strip():
        return {"errors": {"title": "Обязательное поле"}}, 422
    task = Task(title=title.strip())
    db.session.add(task)
    db.session.commit()
    return task.to_dict(), 201


def create_app(database_uri: str = "sqlite:///tasks.db") -> Flask:
    app = Flask(__name__)
    app.config["SQLALCHEMY_DATABASE_URI"] = database_uri
    db.init_app(app)
    app.register_blueprint(bp)
    return app
```

- **Фабрика `create_app()`** создаёт приложение с нужными настройками: в тестах — своя база.
- **Blueprint** — группа маршрутов, как `Route::prefix()->group()`.
- Словарь превращается в JSON сам, второй элемент кортежа — код ответа.
- `get_json()` без заголовка `Content-Type: application/json` даёт `415`, при сломанном JSON — `400`.

Зачем фабрика: с глобальным `app` тестам не дать другую базу, а модули импортируют друг друга по кругу. Приложению нужны маршруты, маршрутам нужно приложение. Blueprint разрывает круг: модуль объявляет `bp` и о приложении не знает.

## Контекст

`request`, `g`, `current_app` выглядят глобальными, но у каждого запроса свои. Вне запроса будет `RuntimeError: Working outside of application context`. Так бывает в скриптах и фоновых задачах, лечится `with app.app_context():`.

Flask готовит эти данные перед обработкой запроса и убирает после, поэтому одновременные запросы не мешают друг другу. В фоновую задачу `request` не передать: возьмите нужные значения заранее и отправьте аргументами. `g` живёт один запрос, хотя название обещает «global».

## Тест

```python
@pytest.fixture
def client():
    app = create_app("sqlite:///:memory:")
    with app.app_context():
        db.create_all()
        yield app.test_client()


def test_create_and_show(client):
    assert client.post("/api/tasks", json={"title": " Хлеб "}).status_code == 201
    assert client.get("/api/tasks/1").json == {"id": 1, "title": "Хлеб", "done": False}
```

## Что выбрать

| | Django | Flask | FastAPI |
| --- | --- | --- | --- |
| Из коробки | ORM, админка, вход | Почти ничего | Проверка данных, документация API |
| Сильная сторона | Большой продукт с админкой | Небольшой сервис, свой набор библиотек | API и много ожидания сети |
| Протокол | WSGI и ASGI | WSGI | ASGI |

Отвечайте от задачи, а не «FastAPI быстрее»: нужна админка и роли за месяц — Django, отдельный сервис для мобильного приложения — FastAPI. Узким местом обычно будет база.

По опросу JetBrains за 2024 год все трое почти равны: FastAPI — 38%, Django — 35%, Flask — 34%. Поэтому на собеседовании важнее объяснить выбор, чем назвать «лучший».

## WSGI и ASGI

Это договорённость между сервером и приложением. **WSGI** обслуживает запрос синхронно: один воркер — один запрос, как PHP-FPM. **ASGI** поддерживает `async` и WebSocket. Встроенный сервер для разработки в проде не используют: берут Gunicorn или Uvicorn.

ASGI сам по себе не ускоряет. Синхронный запрос к базе внутри `async def` остановит весь цикл событий, а вычислениям помогают процессы, а не `async`. Flask работает по WSGI, FastAPI по ASGI, Django умеет оба.

## Проверь себя

1. Зачем нужна фабрика приложения?
2. Почему `current_app` не работает в фоновой задаче?
3. Нужна внутренняя система с админкой за месяц. Что возьмёте и почему?

## Источники

- [Flask: фабрика приложения](https://flask.palletsprojects.com/en/stable/patterns/appfactories/)
- [Flask: контекст](https://flask.palletsprojects.com/en/stable/appcontext/)
- [Django: WSGI и ASGI](https://docs.djangoproject.com/en/stable/howto/deployment/)
- [Опрос JetBrains](https://blog.jetbrains.com/pycharm/2025/09/the-most-popular-python-frameworks-and-libraries-in-2025/)
