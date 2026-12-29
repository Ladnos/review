<?php

return [
    'title' => 'Код-ревью: API на Django REST Framework',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 25,
    'source' => 'https://www.django-rest-framework.org/api-guide/permissions/',
    'lesson' => 'python-web/02-drf#Сериализатор',
    'q' => <<<'MD'
```python
class DocumentSerializer(serializers.ModelSerializer):
    author_name = serializers.SerializerMethodField()
    comments_count = serializers.SerializerMethodField()

    class Meta:
        model = Document
        fields = "__all__"

    def get_author_name(self, obj):
        return obj.author.name

    def get_comments_count(self, obj):
        return len(obj.comments.all())


class DocumentViewSet(viewsets.ModelViewSet):
    queryset = Document.objects.all()
    serializer_class = DocumentSerializer

    @action(detail=True, methods=["get"])
    def view(self, request, pk=None):
        document = Document.objects.get(pk=pk)
        document.views = document.views + 1
        document.save()
        return Response(DocumentSerializer(document).data)

    @action(detail=False)
    def search(self, request):
        q = request.GET["q"]
        rows = Document.objects.raw(f"SELECT * FROM docs_document WHERE title LIKE '%{q}%'")
        return Response(DocumentSerializer(rows, many=True).data)
```
MD,
    'hints' => ['Кто увидит чужие документы?', 'Сколько запросов нужно на список из 50 документов?', 'Какие ответы получит клиент при неизвестном id и без параметра `q`?'],
    'rubric' => [
        ['critical', 'Нет прав: `permission_classes` и `get_queryset()` с владельцем'],
        ['critical', 'SQL-инъекция в `raw`'],
        ['critical', '`"__all__"` отдаёт и позволяет менять любые поля, в том числе автора'],
        ['middle', 'N+1: `select_related` и `annotate(Count(...))`'],
        ['middle', 'Счётчик теряет обновления: `F("views") + 1`; изменение данных по GET'],
        ['middle', '`.get()` и `request.GET["q"]` дают `500` вместо `404` и `400`'],
        ['plus', 'Нет постраничного вывода; действие обходит `get_object()`, а с ним и проверку прав'],
    ],
    'a' => <<<'MD'
```python
class DocumentSerializer(serializers.ModelSerializer):
    author_name = serializers.CharField(source="author.name", read_only=True)
    comments_count = serializers.IntegerField(read_only=True)

    class Meta:
        model = Document
        fields = ["id", "title", "body", "author_name", "comments_count"]


class DocumentViewSet(viewsets.ModelViewSet):
    serializer_class = DocumentSerializer
    permission_classes = [permissions.IsAuthenticated]
    filter_backends = [filters.SearchFilter]
    search_fields = ["title"]

    def get_queryset(self):
        return (
            Document.objects.filter(author=self.request.user)
            .select_related("author")
            .annotate(comments_count=Count("comments"))
            .order_by("-id")
        )

    def perform_create(self, serializer):
        serializer.save(author=self.request.user)
```

Только что созданный объект не прошёл через `annotate`, поэтому поля `comments_count` в ответе на `POST` не будет, пока не задать ему `default=0`. Это частая мелкая ошибка после такой переделки.
MD,
];
