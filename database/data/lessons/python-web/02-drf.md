# Django REST Framework: API за полчаса

DRF добавляет к Django сериализаторы, права доступа и готовые наборы методов. Пример проверен на DRF 3.18.

## Сериализатор

Работает в обе стороны: проверяет вход, как Form Request, и собирает ответ, как API Resource.

```python
class TaskSerializer(serializers.ModelSerializer):
    project_name = serializers.CharField(source="project.name", read_only=True)

    class Meta:
        model = Task
        fields = ["id", "project", "project_name", "title", "done"]
        read_only_fields = ["done"]

    def validate_project(self, project: Project) -> Project:
        if project.owner != self.context["request"].user:
            raise serializers.ValidationError("Это чужой проект")
        return project
```

- Перечисляйте `fields` явно. `"__all__"` однажды отдаст наружу новое секретное поле.
- Ошибка проверки — ответ `400`, а не `422`, как в Laravel и FastAPI.
- Уникальность из модели сериализатор проверит сам, но от гонки защищает только ограничение в базе.

Опасность `"__all__"` двойная: новое поле, например `is_staff`, не только уйдёт в ответ, но и станет доступно **для записи**. Владельца берут не из запроса, а в `perform_create`: `serializer.save(owner=self.request.user)`. `SerializerMethodField`, который ходит в связь, легко создаёт N+1.

## ViewSet

```python
class TaskViewSet(viewsets.ModelViewSet):
    serializer_class = TaskSerializer
    permission_classes = [permissions.IsAuthenticated]

    def get_queryset(self):
        return Task.objects.filter(project__owner=self.request.user).select_related("project")

    @action(detail=True, methods=["post"])
    def finish(self, request, pk=None):
        task = self.get_object()
        task.done = True
        task.save(update_fields=["done"])
        return Response(self.get_serializer(task).data)


router = routers.DefaultRouter()
router.register("tasks", TaskViewSet, basename="task")
```

Получились список, просмотр, создание, изменение, удаление и `POST /tasks/{id}/finish/`.

**Главное для безопасности — `get_queryset()`.** Чужая запись не попадает в выборку, поэтому ответ `404`. Если написать `Task.objects.all()`, любой вошедший пользователь прочитает чужие задачи.

`has_object_permission()` вызывается из `get_object()`. Для списка он **не** вызывается: список ограничивает только `get_queryset()`.

## Тест

```python
def test_stranger_gets_404(api):
    stranger = User.objects.create_user("stranger")
    project = Project.objects.create(name="Чужой", owner=stranger)
    task = Task.objects.create(project=project, title="Секрет")

    assert api.get(f"/api/tasks/{task.id}/").status_code == 404
```

`APIClient().force_authenticate(user)` входит без пароля. Число запросов проверяет `django_assert_num_queries` из pytest-django: так N+1 не вернётся незаметно.

## 401 или 403

Неизвестному пользователю DRF ответит `401`, только если первый класс аутентификации умеет назвать схему в заголовке `WWW-Authenticate`: например, токены. С настройками по умолчанию первой стоит сессия, и ответ будет `403`.

Смысл кодов: `401` — «я не знаю, кто ты», `403` — «знаю, но нельзя». Приложению это важно: на `401` оно обновит токен или покажет вход, а на `403` повторять бесполезно. Хотите `401` — поставьте класс с токеном первым в `authentication_classes`.

## Фоновые задачи

Стандартный выбор — **Celery** с RabbitMQ или Redis. В Django 6 появился общий интерфейс задач `django.tasks`, но встроенный обработчик выполняет их сразу, поэтому для работы в фоне всё равно нужен отдельный бэкенд.

```python
@shared_task(autoretry_for=(ConnectionError,), retry_backoff=True, max_retries=5)
def send_receipt(order_id: int) -> None: ...
```

Правила как в Laravel: передавать id, а не объект, ждать повторного запуска, ставить после `COMMIT`. **Ловушка Celery:** сообщение по умолчанию подтверждается **до** выполнения. Воркер упал — задача пропала. `acks_late=True` подтверждает после, но тогда возможен повтор.

`BackgroundTasks` в FastAPI живёт в том же процессе и пропадёт при перезапуске. Для писем и денег не годится.

## Проверь себя

1. Где ограничить список задач текущим пользователем и почему не в permission?
2. Почему DRF ответил `403` вместо `401`?
3. Сериализатор проверил уникальность, а в базе всё равно ошибка. Как так вышло?

## Источники

- [Сериализаторы](https://www.django-rest-framework.org/api-guide/serializers/)
- [ViewSets](https://www.django-rest-framework.org/api-guide/viewsets/)
- [Права доступа](https://www.django-rest-framework.org/api-guide/permissions/)
- [Аутентификация: 401 и 403](https://www.django-rest-framework.org/api-guide/authentication/#unauthorized-and-forbidden-responses)
- [Django Tasks](https://docs.djangoproject.com/en/stable/topics/tasks/)
- [Celery: задачи](https://docs.celeryq.dev/en/stable/userguide/tasks.html)
