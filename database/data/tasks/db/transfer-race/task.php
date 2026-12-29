<?php

return [
    'title' => 'Перевод денег и гонка запросов',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://www.postgresql.org/docs/current/explicit-locking.html',
    'lesson' => 'db/04-transactions#Lost update',
    'q' => <<<'MD'
Перевод денег между счетами написан так (псевдокод):

```text
BEGIN
balance = SELECT balance FROM accounts WHERE id = :from
if balance < :amount: ROLLBACK
UPDATE accounts SET balance = :balance - :amount WHERE id = :from
UPDATE accounts SET balance = balance + :amount WHERE id = :to
COMMIT
```

1. Как два одновременных перевода уведут деньги «из воздуха» на уровне `READ COMMITTED`? Распишите по шагам.
2. Исправьте двумя способами.
3. Почему после исправления могут появиться deadlock и как их избежать?
4. Клиент не дождался ответа и повторил запрос. Как не списать дважды?
MD,
    'hints' => ['Второй запрос читает баланс до того, как первый его записал.', 'Условие можно перенести прямо в `UPDATE ... WHERE balance >= :amount`.', 'А переводит Б, Б переводит А — в каком порядке берутся блокировки?'],
    'rubric' => [
        ['critical', 'Описывает lost update: оба прочитали одинаковый баланс'],
        ['critical', '`SELECT ... FOR UPDATE` или атомарный `UPDATE` с условием и проверкой числа изменённых строк'],
        ['critical', 'Блокирует счета в одном порядке, например по возрастанию `id`'],
        ['middle', 'Ключ идемпотентности с уникальным индексом'],
        ['middle', 'Добавляет `CHECK (balance >= 0)` как последнюю защиту'],
        ['plus', 'Рассказывает про `REPEATABLE READ` или `SERIALIZABLE` и повтор при ошибке 40001'],
        ['plus', 'Предлагает хранить проводки, а не только баланс'],
    ],
    'a' => <<<'MD'
**Гонка.** На счёте 100, два перевода по 100. Оба читают 100, оба проходят проверку, оба пишут 0. Получатели получили 200.

**Способ 1.** `SELECT id, balance FROM accounts WHERE id IN (:from, :to) ORDER BY id FOR UPDATE`. Второй перевод подождёт и прочитает уже новый баланс.

**Способ 2.** `UPDATE accounts SET balance = balance - :amount WHERE id = :from AND balance >= :amount`. Если изменено 0 строк — денег не хватило. На `READ COMMITTED` второй `UPDATE` дождётся первого и перепроверит условие на свежей строке.

**Deadlock** возникает при встречных переводах, если каждый сначала блокирует свой счёт. Единый порядок блокировок убирает эту причину.

**Повтор запроса.** Клиент присылает ключ, таблица переводов имеет по нему уникальный индекс, запись создаётся в той же транзакции.
MD,
];
