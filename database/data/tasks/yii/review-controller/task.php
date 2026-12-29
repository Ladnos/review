<?php

return [
    'title' => 'Код-ревью: контроллер на Yii2',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 25,
    'source' => 'https://www.yiiframework.com/doc/guide/2.0/en/security-best-practices',
    'lesson' => 'yii/01-basics#Права: AccessControl и RBAC',
    'q' => <<<'MD'
```php
class InvoiceController extends Controller
{
    public $enableCsrfValidation = false;

    public function actionIndex($sort = 'id', $q = '')
    {
        $invoices = Invoice::find()
            ->where("number LIKE '%$q%'")
            ->orderBy($sort)
            ->all();

        return $this->render('index', ['invoices' => $invoices]);
    }

    public function actionUpdate($id)
    {
        $invoice = Invoice::findOne($id);
        $invoice->attributes = Yii::$app->request->post('Invoice');
        $invoice->save(false);

        return $this->redirect(['view', 'id' => $id]);
    }

    public function actionDelete($id)
    {
        Invoice::deleteAll("id = $id");

        return $this->redirect(['index']);
    }
}
```

В представлении: `<?= $invoice->comment ?>` и `<?= $invoice->customer->name ?>`.
MD,
    'hints' => ['Кто может открыть эти страницы?', 'Что отключает `save(false)`?', 'Сколько запросов сделает список из 500 счетов?'],
    'rubric' => [
        ['critical', 'Инъекции в `where` и `deleteAll`'],
        ['critical', 'Нет проверки доступа: ни входа, ни владельца счёта'],
        ['critical', 'XSS: `Html::encode()` в представлении'],
        ['critical', 'CSRF отключён, а удаление работает и через GET: нужен `VerbFilter`'],
        ['middle', '`save(false)` пропускает `rules()`'],
        ['middle', 'N+1 на `customer`, нет постраничного вывода'],
        ['middle', '`findOne` может вернуть `null`: нужен `404`'],
        ['plus', '`deleteAll` не вызывает события модели'],
    ],
    'a' => <<<'MD'
```php
public function behaviors(): array
{
    return [
        'access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]],
        'verbs' => ['class' => VerbFilter::class, 'actions' => ['delete' => ['POST']]],
    ];
}

private function findModel(int $id): Invoice
{
    return Invoice::findOne(['id' => $id, 'owner_id' => Yii::$app->user->id])
        ?? throw new NotFoundHttpException('Счёт не найден');
}
```

- Поиск: `->andFilterWhere(['like', 'number', $q])`.
- Список: `ActiveDataProvider` с `Sort`, где перечислены разрешённые колонки, и `->with('customer')`.
- Изменение: `load()` и `save()` с проверкой результата.
- Удаление: `$this->findModel($id)->delete()`.
MD,
];
