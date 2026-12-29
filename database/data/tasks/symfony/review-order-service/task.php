<?php

return [
    'title' => 'Код-ревью: сервис заказов на Symfony',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 30,
    'source' => 'https://symfony.com/doc/current/doctrine.html',
    'lesson' => 'symfony/02-doctrine-messenger#Ошибка закрывает EntityManager',
    'q' => <<<'MD'
```php
final class OrderImporter
{
    private array $errors = [];

    public function __construct(
        private EntityManagerInterface $em,
        private ContainerInterface $container,
    ) {}

    public function import(iterable $rows): array
    {
        foreach ($rows as $row) {
            try {
                $customer = $this->em->getRepository(Customer::class)->findOneBy(['email' => $row['email']]);
                $order = new Order($customer, $row['total']);
                $this->em->persist($order);
                $this->em->flush();
                $this->container->get(Mailer::class)->sendOrder($order);
            } catch (\Exception $e) {
                $this->errors[] = $e->getMessage();
            }
        }

        return $this->errors;
    }
}
```

Сервис работает в обработчике Messenger. На 50 000 строк он медленный, съедает память, а после первой ошибки базы не импортирует больше ничего. Почему? Как исправить?
MD,
    'hints' => ['Что происходит с EntityManager после ошибки во время `flush()`?', 'Сколько раз будет создан сам сервис в долгоживущем воркере?', 'Что хранит Unit of Work после 50 000 `persist`?'],
    'rubric' => [
        ['critical', 'После ошибки базы EntityManager закрыт, нужен `resetManager()`'],
        ['critical', '`flush()` на каждой строке: собирать пачками и вызывать `clear()`'],
        ['critical', '`$errors` в свойстве переживёт импорт: сервис один на весь воркер'],
        ['middle', 'Service locator вместо зависимости: `Mailer` внедрить в конструктор'],
        ['middle', 'Отдельный запрос за каждым клиентом: загрузить пачкой'],
        ['middle', 'Письмо уходит в цикле и не откатывается: отправлять сообщением'],
        ['plus', '`$customer` может быть `null`; пользователю не показывают сырой текст исключения'],
    ],
    'a' => <<<'MD'
- **Импорт умирает после ошибки.** Doctrine закрывает EntityManager, и дальше каждый вызов падает. Внедряйте `ManagerRegistry` и после ошибки вызывайте `resetManager()`, а данные проверяйте **до** записи, чтобы ошибок базы почти не было.
- **Память.** Unit of Work держит все сущности. Каждые 200–500 строк — `flush()` и `clear()`. После `clear()` старые объекты отсоединены: клиентов нужно загрузить заново или взять ссылку `getReference()`.
- **Скорость.** Вместо 50 000 `findOneBy` — один запрос на пачку по списку email.
- **Состояние.** Сервис один на контейнер, а воркер живёт долго: ошибки прошлого импорта попадут в следующий. Верните результат локальной переменной.
- `$container->get(Mailer::class)` скорее всего вообще не сработает: сервисы приватные.
MD,
];
