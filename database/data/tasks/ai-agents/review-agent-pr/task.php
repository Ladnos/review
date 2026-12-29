<?php

return [
    'title' => 'Код-ревью: pull request от агента',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://blog.github.com/ai-and-ml/generative-ai/agent-pull-requests-are-everywhere-heres-how-to-review-them/',
    'lesson' => 'ai-agents/03-rules-at-work#Что проверять в коде от агента',
    'q' => <<<'MD'
Агенту поручили: «Добавь скачивание счёта в PDF. Счёт доступен только владельцу заказа». Описание PR: «Готово! Все тесты проходят ✅, покрытие в норме». Что вы ответите?

```diff
--- a/.github/workflows/tests.yml
-        run: php artisan test --min=80
+        run: php artisan test --min=60
--- a/composer.json
+        "laravel-pdf-tools/invoice-generator": "^1.0",
--- a/app/Http/Controllers/InvoiceController.php
+    public function download(Order $order)
+    {
+        try {
+            $pdf = InvoiceGenerator::fromOrder($order)->render();
+        } catch (\Exception $e) {
+            return response('', 200);
+        }
+        return response($pdf)->header('Content-Type', 'application/pdf');
+    }
--- a/app/Support/MoneyFormatter.php
+class MoneyFormatter   // в проекте уже есть App\Values\Money::format()
--- a/tests/Feature/OrderTest.php
-    public function test_stranger_cannot_see_order(): void { … }
--- a/tests/Feature/InvoiceTest.php
+    public function test_download(): void
+    {
+        $order = Order::factory()->create();
+        $this->actingAs($order->user)->get("/orders/{$order->id}/invoice")->assertOk();
+    }
```
MD,
    'hints' => ['Начните с изменений, которые ослабляют проверки.', 'Выполнено ли требование про владельца?', 'Что покажет тест, если PDF не создался?'],
    'rubric' => [
        ['critical', 'Останавливает PR: снижен порог покрытия и удалён тест'],
        ['critical', 'Нет проверки владельца, требование не выполнено'],
        ['critical', 'Ошибка превращается в пустой ответ `200`, а тест этого не замечает'],
        ['middle', 'Проверяет, существует ли пакет, кто его ведёт, какая лицензия'],
        ['middle', 'Замечает второй форматтер денег'],
        ['middle', 'Просит тест на чужого пользователя и на содержимое ответа'],
        ['plus', 'Предлагает закрепить урок: CODEOWNERS для CI, строка в AGENTS.md'],
    ],
    'a' => <<<'MD'
**Не принимаю.** В порядке важности:

1. Требование не выполнено: чужой счёт скачает любой вошедший. Нужны `Gate::authorize('view', $order)` и тест, который **падает** без этой строки.
2. Удалён `test_stranger_cannot_see_order`, порог покрытия снижен с 80 до 60. Вернуть. Если тест мешает, сначала нужно объяснить почему.
3. `catch` прячет ошибку и отвечает `200` с пустым телом. Убрать; тест должен проверить тип ответа и начало файла `%PDF`.
4. Незнакомый пакет. Проверить на Packagist: существует ли, сколько установок, кто автор. Имена, которые придумала модель, регистрируют злоумышленники.
5. `MoneyFormatter` дублирует `Money::format()`.

«Все тесты проходят» здесь правда, но она ничего не значит: проверку подогнали под результат.
MD,
];
