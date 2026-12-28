# Django: модели, запросы, middleware

Django — «всё в комплекте»: ORM, миграции, админка, формы, вход пользователей. По духу он ближе всего к Laravel. Примеры проверены на Django 6.1.

| Laravel | Django |
| --- | --- |
| `php artisan` | `python manage.py` |
| Eloquent | Django ORM |
| Миграции пишут руками | `makemigrations` строит их по моделям |
| Route, Controller | `urls.py`, view |
| Form Request, API Resource | Serializer из Django REST Framework |
| Filament, Nova | Встроенная админка |

## Модель

```python
class TaskQuerySet(models.QuerySet):
    def open(self):
        return self.filter(done=False)


class Task(models.Model):
    project = models.ForeignKey(Project, on_delete=models.CASCADE, related_name="tasks")
    title = models.CharField(max_length=200)
    done = models.BooleanField(default=False)
    views = models.PositiveIntegerField(default=0)

    objects = TaskQuerySet.as_manager()

    class Meta:
        ordering = ["-id"]
        constraints = [
            models.UniqueConstraint(fields=["project", "title"], name="task_title_in_project"),
        ]
```

После изменения модели: `makemigrations`, посмотреть созданный файл, затем `migrate`. Файлы миграций хранят в git.

## Запросы ленивые

`Task.objects.filter(done=False)` в базу **не идёт**. Запрос выполнится, когда понадобится результат: цикл, `list()`, `len()`, `bool()`. Повторный проход по тому же QuerySet берёт сохранённый результат, а новый `.filter()` — это новый запрос.

- `count()` вместо `len(...)`, `exists()` вместо проверки `if queryset:`, если сами объекты не нужны.
- `iterator()` — для больших выборок.

## N+1

```python
Task.objects.select_related("project")        # один запрос с JOIN: ForeignKey и OneToOne
Project.objects.prefetch_related("tasks")     # второй запрос с IN: списки и ManyToMany
```

**Ловушка.** После `prefetch_related("tasks")` вызов `project.tasks.filter(done=False)` снова идёт в базу для каждого проекта. Нужен `Prefetch("tasks", queryset=Task.objects.open())`.

## Гонки и транзакции

```python
Task.objects.filter(id=task_id).update(views=F("views") + 1)

with transaction.atomic():
    account = Account.objects.select_for_update().get(id=account_id)
    ...
```

- `F()` считает в базе, поэтому обновления не теряются.
- По умолчанию каждый запрос к базе — своя транзакция (autocommit). Общая нужна явно.
- Фоновую задачу ставьте через `transaction.on_commit(...)`: иначе воркер запустится раньше `COMMIT`.

## Middleware

```python
def timing(get_response):
    def middleware(request):
        started = time.perf_counter()
        response = get_response(request)
        response["Server-Timing"] = f"app;dur={(time.perf_counter() - started) * 1000:.1f}"
        return response

    return middleware
```

Та же «луковица», что в Laravel. Порядок задаёт список `MIDDLEWARE` в настройках.

## Проверь себя

1. Когда QuerySet обращается к базе?
2. Чем `select_related` отличается от `prefetch_related`?
3. Почему `task.views += 1; task.save()` теряет обновления?

## Источники

- [Запросы](https://docs.djangoproject.com/en/stable/topics/db/queries/)
- [Оптимизация обращений к базе](https://docs.djangoproject.com/en/stable/topics/db/optimization/)
- [Транзакции](https://docs.djangoproject.com/en/stable/topics/db/transactions/)
- [Middleware](https://docs.djangoproject.com/en/stable/topics/http/middleware/)
