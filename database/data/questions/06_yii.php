<?php

return [
    'slug' => 'yii',
    'name' => 'Yii2',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Как устроено приложение Yii2? Что такое Yii::$app?',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/structure-application-components',
            'lesson' => 'yii/01-basics#Приложение и Yii::$app',
            'a' => <<<'MD'
Входной скрипт создаёт объект `yii\web\Application` из массива настроек. Он доступен как `Yii::$app`, а внутри лежат **компоненты**: `db`, `user`, `request`, `cache`, `urlManager`.

Компонент создаётся при первом обращении и дальше один на всё приложение.

Путь запроса: `index.php` → приложение → `urlManager` находит маршрут → контроллер → фильтры → действие → ответ.

**Слабое место.** `Yii::$app->...` — это service locator. В бизнес-логике он прячет зависимости и мешает тестам. Лучше передавать нужное через конструктор: контейнер Yii умеет подставлять зависимости по типам.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работают rules() и сценарии? Что такое безопасные атрибуты?',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/structure-models#safe-attributes',
            'lesson' => 'yii/01-basics#Модель',
            'a' => <<<'MD'
`rules()` проверяют данные и заодно решают, какие поля можно заполнить массово. `load()` и `$model->attributes = [...]` меняют только **безопасные** атрибуты: те, для которых есть правило в текущем сценарии. Остальные молча отбрасываются.

**Сценарий** включает часть правил:

```php
[['title'], 'required', 'on' => 'create'],
[['done'], 'boolean', 'on' => 'finish'],
```

- Нужно разрешить поле без проверки — правило `safe`.
- Нужно проверять, но не принимать от пользователя — восклицательный знак: `['!project_id', 'integer']`.

**На практике** много сценариев запутывают модель. Проще сделать отдельную форму (`yii\base\Model`) на каждое действие, как Form Request в Laravel.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем with() отличается от joinWith() в Yii2?',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/db-active-record#joining-with-relations',
            'lesson' => 'yii/01-basics#Запросы',
            'a' => <<<'MD'
- `with('project')` — отдельный запрос `WHERE id IN (...)`. Убирает N+1.
- `joinWith('project')` — добавляет `LEFT JOIN` **и** по умолчанию ещё загружает связь отдельным запросом. Нужен, чтобы фильтровать или сортировать по связанной таблице.
- `innerJoinWith()` — то же с `INNER JOIN`.
- `joinWith('project', false)` — только соединение, без загрузки.

```php
Task::find()->joinWith('project p')->where(['p.name' => 'Дом'])->all();
```

**Свойство и метод.** `$task->project` — объект или `null`, результат запоминается. `$task->getProject()` — запрос, который можно дополнить, и выполняется он каждый раз заново.

При `joinWith` со списком (`hasMany`) строки размножаются, поэтому постраничный вывод нужно проверять отдельно.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'save() вернул false, но ошибки нет. Что происходит?',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/db-active-record#data-validation',
            'lesson' => 'yii/01-basics#Сохранение',
            'a' => <<<'MD'
`save()` сначала вызывает `validate()`. Если проверка не прошла, запись не выполняется, возвращается `false`, **исключения нет**. Причина лежит в `$model->errors`.

```php
if (! $task->save()) {
    throw new RuntimeException('Не сохранено: '.json_encode($task->errors, JSON_UNESCAPED_UNICODE));
}
```

Второй источник `false` — обработчик `beforeSave()`, который забыл вернуть `parent::beforeSave($insert)`.

**Опасный «ремонт»** — заменить на `save(false)`: ошибка исчезнет вместе с проверкой, и в базу попадут неверные данные.

Проверяйте результат каждого `save()`, особенно внутри транзакции: `false` сам её не откатит, и вы зафиксируете половину работы.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое поведения (behaviors) и события в Yii2?',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/concept-behaviors',
            'lesson' => 'yii/01-basics#Поведения и фильтры',
            'a' => <<<'MD'
**Событие** — именованный момент: `EVENT_BEFORE_INSERT`, `EVENT_AFTER_UPDATE`. К нему подключают обработчики через `on()`.

**Поведение** — класс, который добавляет объекту свойства, методы и обработчики событий:

```php
public function behaviors(): array
{
    return [TimestampBehavior::class];   // заполнит created_at и updated_at
}
```

Отличие от трейта: поведение подключают и настраивают во время работы, а конфликт имён решается порядком подключения. Обратная сторона — IDE и статический анализ видят его хуже.

**Ловушка:** `updateAll()`, `deleteAll()`, `updateAllCounters()` идут прямым запросом, поэтому ни события, ни поведения не сработают.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как ограничить доступ в Yii2? AccessControl и RBAC.',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/security-authorization',
            'lesson' => 'yii/01-basics#Права: AccessControl и RBAC',
            'a' => <<<'MD'
**AccessControl** — фильтр контроллера, простые правила: гость, вошедший, роль.

```php
'access' => [
    'class' => AccessControl::class,
    'rules' => [['allow' => true, 'actions' => ['index'], 'roles' => ['@']]],
],
```

`?` — гость, `@` — вошедший. Правила проверяются сверху вниз до первого подходящего; если не подошло ни одно, доступ **запрещён**.

**RBAC** — роли и разрешения в базе или файлах. Разрешения вкладываются друг в друга, а **Rule** добавляет условие: «можно, если это твоя статья».

```php
if (! Yii::$app->user->can('updatePost', ['post' => $post])) {
    throw new ForbiddenHttpException;
}
```

Самая частая дыра: проверили, что пользователь вошёл, но не проверили, что запись его.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что даёт yii\\rest\\ActiveController и что в нём опасно?',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/rest-controllers',
            'lesson' => 'yii/01-basics#Поведения и фильтры',
            'a' => <<<'MD'
Вы указываете `$modelClass` и получаете `index`, `view`, `create`, `update`, `delete`, выбор формата ответа, постраничный вывод и ошибки проверки с кодом `422`.

**Опасно то, что доступ к записям никто не проверяет:**

- `checkAccess()` по умолчанию пустой. Переопределите его: он вызывается для `view`, `update`, `delete`, а для `index` и `create` — без модели.
- Список нужно ограничить самому: через `prepareDataProvider` в `actions()`.
- `fields()` определяет, что попадёт в ответ. По умолчанию — **все** колонки, вместе с хешем пароля и токенами.

Вход по токену подключают поведением `authenticator`: `HttpBearerAuth`. Для API отключают сессию: `enableSession => false`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как в Yii2 обработать миллион строк и не съесть память?',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/db-query-builder#batch-query',
            'lesson' => 'yii/01-basics#Запросы',
            'a' => <<<'MD'
`all()` загрузит всё сразу. Вместо него:

```php
foreach (Order::find()->with('user')->each(500) as $order) {
    // по одному объекту, из базы пачками по 500
}
```

`batch(500)` отдаёт массив из 500 записей, `each(500)` — по одной.

**Подвох с MySQL.** Драйвер по умолчанию забирает **весь результат** в память PHP, поэтому `each()` экономит только на создании объектов. Решения:

- отдельное соединение с `PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false` (с PHP 8.4 есть и `Pdo\Mysql::ATTR_USE_BUFFERED_QUERY`, старое имя в 8.5 объявлено устаревшим). Пока читаете, другие запросы в нём невозможны;
- идти по первичному ключу: `WHERE id > :last ORDER BY id LIMIT 500`. Это проще и продолжается после сбоя.

Если нужно изменить много строк одинаково, хватит одного `updateAll()`.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Как Yii2 защищает от SQL-инъекций и XSS и где эта защита не работает?',
            'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/security-best-practices',
            'lesson' => 'yii/01-basics#SQL-инъекции и XSS в Yii2',
            'a' => <<<'MD'
**SQL.** Условие массивом безопасно: `where(['email' => $email])`, `['like', 'title', $q]`. Опасно всё, что собирают строкой:

```php
->where("email = '$email'")     // инъекция
->orderBy($_GET['sort'])        // имя колонки от пользователя: проверяйте по списку
```

Со строкой используйте параметры: `->where('email = :e', [':e' => $email])`.

**XSS.** Обычный PHP-шаблон ничего **не экранирует**, в отличие от Blade. Нужно писать `Html::encode($text)`. Для HTML от пользователя — `HtmlPurifier::process()`: он медленный, поэтому результат сохраняют.

**CSRF** включён для форм. Отключать его можно для API с токеном в заголовке, но не для действий, которые работают по cookie.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Чем Yii3 отличается от Yii2 и стоит ли переходить?',
            'source' => 'https://www.yiiframework.com/news/777/yii3-is-released',
            'lesson' => 'yii/01-basics#Yii2 или Yii3',
            'a' => <<<'MD'
Yii3 вышел 31 декабря 2025 года. Это не обновление, а **другой фреймворк**:

- больше 130 отдельных пакетов вместо одного ядра;
- внедрение зависимостей вместо `Yii::$app`;
- стандарты PSR: запрос и ответ, middleware, логи, кеш;
- ActiveRecord — отдельный пакет, можно взять Cycle или Doctrine.

Автоматического перехода с Yii2 нет: нужна переделка.

Обновления безопасности для Yii 2.0 по графику были обещаны до ноября 2026 года, конец жизни ветки — ноябрь 2027. Актуальные сроки смотрите на странице release cycle.

**Разумный ответ:** работающий проект не переписывать целиком. Вынести бизнес-логику из контроллеров и моделей в обычные классы без `Yii::$app`, обновить PHP и переносить части по мере надобности. Для нового проекта сравнить Yii3 с Symfony и Laravel по команде и готовым пакетам.
MD,
        ],
    ],
];
