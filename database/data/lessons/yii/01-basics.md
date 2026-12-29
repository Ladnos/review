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

## Приложение и Yii::$app

`index.php` создаёт объект `yii\web\Application` из массива настроек, и он доступен везде как `Yii::$app`. Внутри лежат **компоненты**: `db`, `user`, `request`, `cache`, `urlManager`. Компонент создаётся при первом обращении и дальше один.

Путь запроса: приложение → `urlManager` находит маршрут → контроллер → фильтры → действие → ответ.

`Yii::$app->db` посреди бизнес-логики — это service locator: зависимость не видна и не подменяется в тесте. Контейнер Yii умеет подставлять объекты в конструктор по типам, поэтому в своих классах берите конструктор.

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

**Сценарии** включают часть правил: `[['done'], 'boolean', 'on' => 'finish']`. Поле без проверки разрешает правило `safe`. Поле, которое проверяют, но не принимают от пользователя, помечают восклицательным знаком: `['!project_id', 'integer']`. Много сценариев запутывают модель, поэтому на каждое действие удобнее отдельная форма `yii\base\Model`, как Form Request в Laravel.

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

Второй источник `false` — ваш `beforeSave()`, который забыл вернуть `parent::beforeSave($insert)`. Особенно опасно это в транзакции: `false` сам ничего не откатывает, и зафиксируется половина работы. Поэтому проверяйте каждый `save()` и бросайте исключение с `$task->errors`.

## Запросы

```php
Task::find()->where(['done' => 0])->andWhere(['like', 'title', $search])->all();
Task::find()->andFilterWhere(['project_id' => $projectId])->all();  // пустой фильтр пропускается
```

Условие массивом подставляет значения безопасно. Строка `where("title = '$search'")` — это SQL-инъекция.

- `$task->project` — объект, `$task->getProject()` — запрос, который можно уточнить.
- N+1 лечит `with('project')`: один дополнительный запрос на связь. `joinWith('project')` добавляет ещё и `JOIN`, он нужен для фильтра по связанной таблице.
- Большие таблицы читают через `each()` или `batch()`. С MySQL этого мало: драйвер по умолчанию загружает весь результат в память.

`joinWith('project')` делает `LEFT JOIN` и **ещё раз** загружает связь отдельным запросом, `innerJoinWith()` — то же с `INNER JOIN`, а `joinWith('project', false)` только соединяет. Со списками (`hasMany`) строки размножаются, и постраничный вывод надо проверять.

**Миллион строк.** `batch(500)` отдаёт пачки, `each(500)` — по одной записи. С MySQL надёжнее идти по ключу: `WHERE id > :last ORDER BY id LIMIT 500`. Так память не растёт, а после сбоя можно продолжить. Одинаковое изменение для всех строк — один `updateAll()`.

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

**События** — именованные моменты жизни объекта: `EVENT_BEFORE_INSERT`, `EVENT_AFTER_UPDATE`. Обработчик подключают через `on()`. Поведение может подписаться сразу на несколько и добавить методы. От трейта оно отличается тем, что подключается и настраивается во время работы. `updateAll()` и `deleteAll()` проходят мимо событий.

**Что ещё закрыть в `ActiveController`.** `fields()` по умолчанию отдаёт **все** колонки, вместе с хешем пароля. Для `index` и `create` метод `checkAccess()` вызывается без модели, поэтому список ограничивайте сами. Для API с токеном выключите сессию: `enableSession => false`.

## Права: AccessControl и RBAC

**AccessControl** — фильтр с простыми правилами: `?` — гость, `@` — вошедший. Правила читают сверху вниз до первого подходящего, ничего не подошло — доступ запрещён.

**RBAC** — роли и разрешения, вложенные друг в друга. Условие «только своя статья» пишут классом `Rule`, а проверяют так: `Yii::$app->user->can('updatePost', ['post' => $post])`.

Обычная дыра: проверили, что человек вошёл, и забыли проверить, что запись его.

## SQL-инъекции и XSS в Yii2

Условие массивом безопасно, строка — нет. Нужна строка — передайте параметры: `where('email = :e', [':e' => $email])`. Имя колонки параметром не передать, поэтому `orderBy($_GET['sort'])` сверяют со списком разрешённых.

PHP-шаблон в Yii2 **ничего не экранирует сам**, в отличие от Blade. Любой чужой текст выводят через `Html::encode()`. Разрешённый HTML чистит `HtmlPurifier::process()`: он медленный, поэтому результат сохраняют. CSRF для форм включён; отключать его можно только там, где вход по токену в заголовке, а не по cookie.

## Yii2 или Yii3

Yii3 — другой фреймворк: больше ста отдельных пакетов, внедрение зависимостей вместо `Yii::$app`, стандарты PSR, ActiveRecord отдельным пакетом. Автоматического перехода нет.

Работающий проект на Yii2 целиком не переписывают. Выносят бизнес-логику в классы без `Yii::$app`, обновляют PHP и переносят по частям. Сроки поддержки Yii2 проверьте на странице release cycle: исправления безопасности обещали до ноября 2026 года, конец ветки — ноябрь 2027.

## Проверь себя

1. `save()` вернул `false`. Где искать причину?
2. Чем `with()` отличается от `joinWith()`?
3. Почему `Yii::$app->db` в бизнес-логике мешает тестам?

## Источники

- [Руководство Yii2: Active Record](https://www.yiiframework.com/doc/guide/2.0/en/db-active-record)
- [REST](https://www.yiiframework.com/doc/guide/2.0/en/rest-quick-start)
- [Сроки поддержки](https://yiiframework.com/release-cycle)
- [Выход Yii3](https://www.yiiframework.com/news/777/yii3-is-released)
- [Безопасность](https://www.yiiframework.com/doc/guide/2.0/en/security-best-practices)
- [Авторизация](https://www.yiiframework.com/doc/guide/2.0/en/security-authorization)
- [Компоненты приложения](https://www.yiiframework.com/doc/guide/2.0/en/structure-application-components)
