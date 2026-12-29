<?php

return [
    'slug' => 'python-web',
    'name' => 'Django, Flask, FastAPI',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Django, Flask или FastAPI: чем отличаются и что выбрать?',
            'source' => 'https://blog.jetbrains.com/pycharm/2025/09/the-most-popular-python-frameworks-and-libraries-in-2025/',
            'lesson' => 'python-web/03-flask#Что выбрать',
            'a' => <<<'MD'
- **Django** — всё в комплекте: ORM, миграции, админка, вход. Для продукта, где нужна админка и много обычных страниц. API — через Django REST Framework.
- **Flask** — маршруты и запросы, остальное выбираете сами. Для небольшого сервиса и нестандартного набора библиотек.
- **FastAPI** — проверка данных по типам, документация OpenAPI, `async`. Для API и работы, где много ожидания сети.

По опросу JetBrains за 2024 год все почти равны: 38%, 35%, 34% у FastAPI, Django и Flask.

**Как отвечать:** не «FastAPI быстрее», а «нужна админка и роли за месяц — Django; отдельный сервис для мобильного приложения — FastAPI». Узким местом обычно будет база, а не фреймворк.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем WSGI отличается от ASGI?',
            'source' => 'https://docs.djangoproject.com/en/stable/howto/deployment/',
            'lesson' => 'python-web/03-flask#WSGI и ASGI',
            'a' => <<<'MD'
Это договорённости между сервером и приложением на Python.

- **WSGI** — синхронный вызов: запрос пришёл, функция вернула ответ. Один рабочий поток занят одним запросом, как воркер PHP-FPM. Серверы: Gunicorn, uWSGI.
- **ASGI** — асинхронный. Один процесс держит много соединений, поддерживает WebSocket. Серверы: Uvicorn, Hypercorn.

Flask — WSGI, FastAPI — ASGI, Django умеет оба.

**Важно:** ASGI сам по себе не ускоряет. Синхронный запрос к базе внутри `async def` остановит весь цикл событий. А вычисления ускоряют процессы, а не `async`.

Встроенный сервер (`runserver`, `flask run`) — только для разработки.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Почему говорят, что QuerySet в Django ленивый?',
            'source' => 'https://docs.djangoproject.com/en/stable/topics/db/queries/#querysets-are-lazy',
            'lesson' => 'python-web/01-django#Запросы ленивые',
            'a' => <<<'MD'
Создание QuerySet не обращается к базе. `filter`, `exclude`, `order_by` только дополняют запрос. Он выполнится, когда нужен результат: цикл, `list()`, `len()`, `bool()`, обращение по индексу, вывод в шаблоне.

Результат **запоминается** в этом QuerySet: второй цикл по той же переменной базу не тронет. Но `qs.filter(...)` создаёт новый QuerySet и новый запрос.

**Следствия:**

- `if qs:` загрузит все строки. Нужен только факт — `qs.exists()`;
- `len(qs)` загрузит все строки, `qs.count()` выполнит `COUNT(*)`. Если строки всё равно понадобятся, `len` выгоднее: один запрос вместо двух;
- `qs[0]` и `qs[1]` на незагруженном QuerySet — два запроса.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'select_related и prefetch_related: в чём разница?',
            'source' => 'https://docs.djangoproject.com/en/stable/ref/models/querysets/#select-related',
            'lesson' => 'python-web/01-django#N+1',
            'a' => <<<'MD'
Оба убирают N+1, но по-разному.

- `select_related("project")` — `JOIN` в том же запросе. Для связи «к одному»: ForeignKey, OneToOne.
- `prefetch_related("tasks")` — второй запрос с `IN` и сборка в Python. Для списков: ManyToMany и обратных связей.

**Ловушка:** после `prefetch_related("tasks")` вызов `project.tasks.filter(done=False)` готовые данные **не использует** и делает запрос на каждый проект. Решение:

```python
Project.objects.prefetch_related(
    Prefetch("tasks", queryset=Task.objects.filter(done=False), to_attr="open_tasks")
)
```

Проверять число запросов удобно тестом: `assertNumQueries` или `django_assert_num_queries`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как в Django безопасно увеличить счётчик или списать остаток?',
            'source' => 'https://docs.djangoproject.com/en/stable/ref/models/expressions/#avoiding-race-conditions-using-f',
            'lesson' => 'python-web/01-django#Гонки и транзакции',
            'a' => <<<'MD'
Так обновления теряются: два запроса прочитают одно и то же число.

```python
product.stock -= 1
product.save()
```

**F-выражение** считает в базе:

```python
updated = Product.objects.filter(id=product_id, stock__gt=0).update(stock=F("stock") - 1)
if not updated:
    raise OutOfStock
```

Условие `stock__gt=0` и уменьшение — одна операция, ниже нуля не уйдёт.

**Блокировка** — когда между чтением и записью есть логика:

```python
with transaction.atomic():
    product = Product.objects.select_for_update().get(id=product_id)
```

`select_for_update` вне транзакции даст ошибку. SQLite его молча игнорирует, поэтому проверять гонку нужно на той же базе, что в проде.

Ограничение `CheckConstraint` в базе — последняя линия защиты.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают миграции в Django и как менять большую таблицу без простоя?',
            'source' => 'https://docs.djangoproject.com/en/stable/topics/migrations/',
            'lesson' => 'python-web/01-django#Модель',
            'a' => <<<'MD'
`makemigrations` сравнивает модели с прошлыми миграциями и создаёт файл, `migrate` применяет. Файлы хранят в git и не меняют после применения. `sqlmigrate` покажет SQL.

Две ветки добавили по миграции от одного предка — будет конфликт, его решает `makemigrations --merge`.

**Без простоя** — в несколько выкладок, потому что старый и новый код какое-то время работают вместе:

1. добавить колонку, которая допускает `NULL`;
2. выложить код, который пишет в обе колонки;
3. перенести данные пачками в `RunPython`, отдельно от изменения схемы;
4. переключить чтение, затем удалить старую колонку.

Индекс на большой таблице PostgreSQL — `AddIndexConcurrently` в миграции с `atomic = False`. Переименование колонки одним шагом сломает ещё не обновлённые копии приложения.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что делает Serializer в DRF и чем опасно fields = "__all__"?',
            'source' => 'https://www.django-rest-framework.org/api-guide/serializers/',
            'lesson' => 'python-web/02-drf#Сериализатор',
            'a' => <<<'MD'
Serializer работает в обе стороны: проверяет вход (`is_valid()` → `validated_data`) и собирает ответ (`.data`). Это Form Request и API Resource в одном классе.

Свои проверки: `validate_<поле>()` для одного поля, `validate()` для нескольких сразу.

**`"__all__"` опасен в обе стороны.** Новое поле модели, например `is_staff` или `internal_note`, автоматически уйдёт в ответ **и** станет доступно для записи. Перечисляйте поля явно, служебные — в `read_only_fields`.

**Что ещё спрашивают:**

- владельца берут не из запроса, а в `perform_create`: `serializer.save(owner=self.request.user)`;
- `SerializerMethodField` со связью легко создаёт N+1;
- ошибка проверки — `400`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как в DRF сделать, чтобы пользователь видел только свои записи?',
            'source' => 'https://www.django-rest-framework.org/api-guide/permissions/',
            'lesson' => 'python-web/02-drf#ViewSet',
            'a' => <<<'MD'
Ограничить выборку:

```python
def get_queryset(self):
    return Task.objects.filter(project__owner=self.request.user)
```

Тогда список содержит только своё, а чужой id даёт `404`.

**Почему одного permission мало.** `has_permission()` проверяет запрос целиком. `has_object_permission()` вызывается только из `get_object()`: в списке он не участвует, а в своём действии с `Task.objects.get(pk=pk)` его обойдут.

**Третье место, о котором забывают, — запись.** Пользователь может создать задачу в чужом проекте, передав его id. Это проверяет сериализатор в `validate_project()`.

Тест: войти вторым пользователем и пройти список, чтение, изменение, удаление и создание с чужим id.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Почему DRF отвечает 403, а не 401, если пользователь не вошёл?',
            'source' => 'https://www.django-rest-framework.org/api-guide/authentication/#unauthorized-and-forbidden-responses',
            'lesson' => 'python-web/02-drf#401 или 403',
            'a' => <<<'MD'
Ответ `401` обязан содержать заголовок `WWW-Authenticate` со способом входа. DRF берёт его у **первого** класса в `authentication_classes`. `SessionAuthentication` такого заголовка не даёт, поэтому DRF отвечает `403`. По умолчанию первой стоит именно она.

Поставьте первым класс с токеном, и будет `401`:

```python
authentication_classes = [TokenAuthentication, SessionAuthentication]
```

**Смысл кодов:** `401` — «я не знаю, кто ты», `403` — «знаю, но нельзя».

Для клиента это важно: на `401` приложение обновляет токен или показывает вход, а на `403` повтор бесполезен.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Когда использовать сигналы Django и какие у них проблемы?',
            'source' => 'https://docs.djangoproject.com/en/stable/topics/signals/',
            'lesson' => 'python-web/01-django#Сигналы',
            'a' => <<<'MD'
Сигнал (`post_save`, `post_delete`) вызывает функцию при событии модели. Похоже на Observer в Eloquent.

**Проблемы:**

- скрытая связь: по коду `order.save()` не видно, что уйдёт письмо;
- `QuerySet.update()`, `bulk_create()` и `bulk_update()` сигналы **не вызывают**;
- обработчик работает внутри текущей транзакции: письмо уйдёт, даже если она откатится;
- выполняются сразу, в том же запросе, а не в фоне;
- `save()` внутри `post_save` легко приводит к бесконечному циклу.

**Когда подходят:** связать независимые приложения или среагировать на модель из чужого пакета.

В своём коде лучше явный вызов: функция `place_order()` создаёт заказ и ставит задачу через `transaction.on_commit()`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое контекст приложения во Flask и откуда ошибка «Working outside of application context»?',
            'source' => 'https://flask.palletsprojects.com/en/stable/appcontext/',
            'lesson' => 'python-web/03-flask#Контекст',
            'a' => <<<'MD'
`current_app`, `g`, `request`, `session` выглядят как глобальные переменные, но указывают на данные **текущего** запроса. Flask подготавливает их перед обработкой и убирает после. Поэтому одновременные запросы не мешают друг другу.

Вне запроса данных нет, и обращение даёт `RuntimeError`. Обычно это скрипт, фоновая задача, поток или тест.

```python
app = create_app()
with app.app_context():
    db.create_all()
```

`request` в фоновую задачу не передать: возьмите нужные значения заранее и отправьте аргументами.

`g` живёт один запрос и удобен для соединения или текущего пользователя. Между запросами он ничего не хранит, хотя по названию (global) часто думают иначе.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Зачем во Flask фабрика приложения и Blueprint?',
            'source' => 'https://flask.palletsprojects.com/en/stable/patterns/appfactories/',
            'lesson' => 'python-web/03-flask#Приложение',
            'a' => <<<'MD'
**Фабрика** — функция `create_app(config)`, которая создаёт и настраивает приложение.

Без неё приложение — глобальная переменная модуля. Тогда тестам не дать другую базу, а модули начинают импортировать друг друга по кругу: `app` нужны маршруты, маршрутам нужен `app`.

Расширения создают отдельно и подключают внутри фабрики:

```python
db = SQLAlchemy()

def create_app(config):
    app = Flask(__name__)
    app.config.from_mapping(config)
    db.init_app(app)
    app.register_blueprint(tasks_bp)
    return app
```

**Blueprint** — группа маршрутов со своим префиксом, обработчиками ошибок и шаблонами. Модуль объявляет `bp`, и сам `app` ему не нужен.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает Depends в FastAPI?',
            'source' => 'https://fastapi.tiangolo.com/tutorial/dependencies/',
            'lesson' => 'python/08-web-db#Depends',
            'a' => <<<'MD'
`Depends(func)` говорит: вызови функцию и передай результат в обработчик. Её параметры тоже берутся из запроса или других зависимостей, получается дерево.

```python
def get_db():
    session = SessionLocal()
    try:
        yield session
    finally:
        session.close()

Db = Annotated[Session, Depends(get_db)]

@app.get("/me")
def me(db: Db, user: Annotated[User, Depends(current_user)]): ...
```

- Код после `yield` — уборка: закрыть сессию.
- В одном запросе зависимость вычисляется **один раз**, даже если нужна в нескольких местах. Отключить это — `use_cache=False`.
- В тестах подменяют: `app.dependency_overrides[get_db] = fake_db`.

Отличие от контейнера Laravel: зависимость — функция и живёт один запрос. Общего объекта на всё приложение она не создаёт, для этого есть `lifespan`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как выполнять фоновые задачи в Python-приложении?',
            'source' => 'https://docs.celeryq.dev/en/stable/userguide/tasks.html',
            'lesson' => 'python-web/02-drf#Фоновые задачи',
            'a' => <<<'MD'
**Celery** — обычный выбор: воркеры отдельными процессами, брокер RabbitMQ или Redis, расписание через Celery Beat. Проще — RQ, Dramatiq, ARQ для `asyncio`.

```python
@shared_task(autoretry_for=(ConnectionError,), retry_backoff=True, max_retries=5)
def send_receipt(order_id: int) -> None: ...
```

**Правила те же, что в Laravel:**

- передавать id, а не объект;
- задача может выполниться дважды, делайте её идемпотентной;
- ставить в очередь после `COMMIT`: `transaction.on_commit(lambda: send_receipt.delay(order.id))`.

**Ловушка Celery:** по умолчанию сообщение подтверждается **до** выполнения. Воркер упал — задача пропала. `acks_late=True` подтверждает после, но тогда возможен повтор.

`BackgroundTasks` в FastAPI работает в том же процессе и пропадёт при перезапуске: годится для мелочей, но не для денег и писем.
MD,
        ],
    ],
];
