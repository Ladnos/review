# Yii2: Active Record, поведения, REST

Yii2 часто встречается в существующих проектах, поэтому на собеседовании спрашивают именно его. Новый **Yii3** вышел 31 декабря 2025 года и устроен иначе: набор отдельных пакетов, контейнер с внедрением зависимостей и стандарты PSR. Примеры ниже проверены на Yii 2.0.56.

| Laravel | Yii2 |
| --- | --- |
| `app()` и контейнер | `Yii::$app` (service locator) и `Yii::$container` |
| Eloquent | `ActiveRecord` |
| Form Request | `rules()` в модели или отдельная форма `yii\base\Model` |
| Middleware | Фильтры в `behaviors()` |
| Gate и Policy | RBAC: роли, разрешения, правила |
| `php artisan` | `php yii` |

## Модель

```php
class Task extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%task}}';           // {{%…}} добавит префикс таблиц
    }

    public function rules(): array
    {
        return [
            [['title'], 'trim'],
            [['title'], 'required'],
            [['title'], 'string', 'max' => 200],
            [['done'], 'boolean'],
        ];
    }

    public function getProject(): ActiveQuery
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }
}
```

`rules()` решают сразу две задачи: проверяют данные и определяют **безопасные** атрибуты. `load()` заполнит только те поля, для которых есть правило. Если пришлют `project_id`, он будет отброшен.

## Сохранение

```php
$task = new Task;
if ($task->load(Yii::$app->request->post()) && $task->save()) {
    return $this->redirect(['view', 'id' => $task->id]);
}
```

- `save()` возвращает `false`, если проверка не прошла, и **не бросает исключение**. Ошибки лежат в `$task->errors`. Забытая проверка результата — частая причина «данные не сохранились».
- `save(false)` пропускает проверку.
- `updateAll()` и `deleteAll()` не вызывают события и поведения.

## Запросы

```php
Task::find()->where(['done' => 0])->andWhere(['like', 'title', $search])->all();
Task::find()->andFilterWhere(['project_id' => $projectId])->all();  // пустой фильтр пропускается
```

Условие массивом подставляет значения безопасно. Строка `where("title = '$search'")` — это SQL-инъекция.

- `$task->project` — объект, `$task->getProject()` — запрос, который можно уточнить.
- N+1 лечит `with('project')`: один дополнительный запрос на связь. `joinWith('project')` добавляет ещё и `JOIN`, он нужен для фильтра по связанной таблице.
- Большие таблицы читают через `each()` или `batch()`. С MySQL этого мало: драйвер по умолчанию загружает весь результат в память.

## Поведения и фильтры

Поведение (behavior) добавляет объекту методы и реакцию на события. `TimestampBehavior` заполняет `created_at` и `updated_at`. Фильтры контроллера — тоже поведения:

```php
class TaskController extends ActiveController
{
    public $modelClass = Task::class;

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = ['class' => HttpBearerAuth::class];

        return $behaviors;
    }
}
```

`ActiveController` сразу даёт список, просмотр, создание, изменение и удаление. **Ловушка:** права на конкретную запись он не проверяет. Переопределите `checkAccess()`, а для списка — `prepareDataProvider`, иначе пользователь увидит чужие данные.

## Проверь себя

1. `save()` вернул `false`. Где искать причину?
2. Чем `with()` отличается от `joinWith()`?
3. Почему `Yii::$app->db` в бизнес-логике мешает тестам?

## Источники

- [Руководство Yii2: Active Record](https://www.yiiframework.com/doc/guide/2.0/en/db-active-record)
- [REST](https://www.yiiframework.com/doc/guide/2.0/en/rest-quick-start)
- [Сроки поддержки](https://yiiframework.com/release-cycle)
- [Выход Yii3](https://www.yiiframework.com/news/777/yii3-is-released)
