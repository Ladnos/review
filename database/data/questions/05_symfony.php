<?php

return [
    'slug' => 'symfony',
    'name' => 'Symfony',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Чем Symfony отличается от Laravel?',
            'source' => 'https://symfony.com/doc/current/index.html',
            'lesson' => 'symfony/01-basics#Symfony и Laravel: что общего',
            'a' => <<<'MD'
Laravel использует компоненты Symfony: HttpFoundation, Console, Routing и другие. Поэтому основа похожа, а подход разный.

- **Зависимости.** В Symfony только внедрение через конструктор, фасадов нет.
- **Данные.** Doctrine — Data Mapper: сущность не знает о базе. Eloquent — Active Record.
- **Настройка.** Symfony явная: атрибуты и YAML. Laravel опирается на соглашения.
- **Контейнер** Symfony компилируется заранее, ошибки зависимостей видны при сборке.
- **Поддержка.** У Symfony есть LTS: 7.4 получает исправления до ноября 2028, безопасность — до ноября 2029.

**Вывод для собеседования:** Laravel быстрее на старте, Symfony удобнее в большом проекте с долгой жизнью и сложной предметной областью. Хорошо спроектировать можно на обоих.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое autowiring и autoconfigure в Symfony?',
            'source' => 'https://symfony.com/doc/current/service_container.html',
            'lesson' => 'symfony/01-basics#Контейнер',
            'a' => <<<'MD'
**Autowiring** подставляет зависимости по типу параметра в конструкторе. **Autoconfigure** назначает классу теги по интерфейсу или атрибуту: команда, подписчик, обработчик сообщений.

Что делать, когда типа мало:

- скалярное значение — `#[Autowire('%env(API_KEY)%')]`;
- две реализации интерфейса — псевдоним в `services.yaml`, `#[AsAlias]` или `#[Autowire(service: '...')]`;
- все реализации сразу — `#[AutowireIterator]`.

```php
public function __construct(
    #[AutowireIterator(Exporter::class)] private iterable $exporters,
) {}
```

Чтобы это сработало, интерфейс помечают `#[AutoconfigureTag]`. Удобно для Strategy: новый класс подхватится сам.

Что доступно для подстановки, покажет `debug:autowiring`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Почему в Symfony нельзя взять сервис через $container->get()?',
            'source' => 'https://symfony.com/doc/current/service_container.html#public-versus-private-services',
            'lesson' => 'symfony/01-basics#Контейнер',
            'a' => <<<'MD'
Сервисы по умолчанию **приватные**: при компиляции контейнер видит, кто от кого зависит, удаляет неиспользуемые и встраивает остальные. Прямой запрос даст `ServiceNotFoundException`.

Это сделано намеренно. `$container->get()` — service locator: зависимость спрятана внутри метода, её не видно в конструкторе и трудно подменить в тесте.

**Правильно** — получить сервис в конструкторе или аргументом метода контроллера. Если нужен набор сервисов, которые создаются по требованию, есть `#[AutowireLocator]`.

В тестах `static::getContainer()` возвращает особый контейнер, где приватные сервисы доступны, кроме тех, что удалены как неиспользуемые.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Какие события проходит запрос в Symfony?',
            'source' => 'https://symfony.com/doc/current/components/http_kernel.html',
            'lesson' => 'symfony/01-basics#Путь запроса',
            'a' => <<<'MD'
1. `kernel.request` — маршрутизация, вход пользователя. Слушатель может сразу вернуть ответ.
2. `kernel.controller` — контроллер выбран, его можно заменить.
3. `kernel.controller_arguments` — аргументы готовы.
4. Выполняется контроллер.
5. `kernel.view` — только если контроллер вернул не `Response`.
6. `kernel.response` — можно изменить ответ.
7. `kernel.finish_request`, затем отправка ответа.
8. `kernel.terminate` — работа после отправки.

Исключение ведёт в `kernel.exception`.

Слушатели выполняются по приоритету: больше число — раньше. Порядок покажет `debug:event-dispatcher kernel.request`.

**Тонкость:** внутренние подзапросы проходят те же события. Если действие нужно один раз, проверяйте `$event->isMainRequest()`.

В Laravel ту же роль играют middleware.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что делают persist() и flush() в Doctrine?',
            'source' => 'https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/working-with-objects.html',
            'lesson' => 'symfony/02-doctrine-messenger#Data Mapper вместо Active Record',
            'a' => <<<'MD'
- `persist($entity)` — «следи за новым объектом». Запроса `INSERT` ещё нет.
- `flush()` — сравнить все отслеживаемые объекты с исходным состоянием и отправить `INSERT`, `UPDATE`, `DELETE` в одной транзакции.

Для сущности, полученной из базы, `persist()` **не нужен**: она уже отслеживается.

За это отвечает **Unit of Work**. Рядом работает **Identity Map**: два `find(1)` вернут один и тот же объект.

**Ошибки:**

- `flush()` в цикле — много транзакций и повторная проверка всех объектов;
- `flush()` внутри репозитория — невозможно собрать несколько действий в одну транзакцию;
- тысячи объектов без `clear()` — растёт память.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как найти и убрать N+1 в Doctrine?',
            'source' => 'https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/dql-doctrine-query-language.html#joins',
            'lesson' => 'symfony/02-doctrine-messenger#N+1',
            'a' => <<<'MD'
Связи по умолчанию ленивые: `$task->getProject()->getName()` в цикле даёт запрос на каждый новый проект. Увидеть это можно в панели Doctrine в Profiler.

**Решение — fetch join:**

```php
$this->createQueryBuilder('t')
    ->addSelect('p')
    ->join('t.project', 'p')
```

Без `addSelect('p')` соединение выполнится, но проект в память не загрузится, и N+1 останется.

**Осторожно со списками.** `JOIN` с коллекцией размножает строки, поэтому `setMaxResults(20)` вернёт меньше объектов, чем ждали. Используйте `Paginator` из Doctrine.

`fetch: 'EAGER'` в сущности — плохое лекарство: связь начнёт грузиться везде, даже где не нужна.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как работает Symfony Messenger и что будет при ошибке обработчика?',
            'source' => 'https://symfony.com/doc/current/messenger.html',
            'lesson' => 'symfony/02-doctrine-messenger#Messenger',
            'a' => <<<'MD'
Сообщение — простой класс с данными. `$bus->dispatch($message)` отправляет его в транспорт (Doctrine, Redis, RabbitMQ), а `messenger:consume` забирает и вызывает обработчик с `#[AsMessageHandler]`. Если транспорт не назначен, обработчик выполнится **сразу**.

**При ошибке:**

- по умолчанию три повтора с растущей паузой: примерно 1, 2, 4 секунды;
- затем сообщение попадает в `failure_transport`, если он настроен. Иначе оно **удаляется**;
- `UnrecoverableMessageHandlingException` отключает повторы;
- посмотреть и вернуть: `messenger:failed:show`, `messenger:failed:retry`.

**Правила:** обработчик идемпотентен, в сообщении id вместо сущности, воркер запускает Supervisor с `--time-limit`, после выкладки — `messenger:stop-workers`.

Чтобы сообщение не ушло раньше `COMMIT`, помогает middleware `doctrine_transaction` вместе с `DispatchAfterCurrentBusStamp` или таблица outbox.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Voter и чем он отличается от роли?',
            'source' => 'https://symfony.com/doc/current/security/voters.html',
            'lesson' => 'symfony/02-doctrine-messenger#Voter',
            'a' => <<<'MD'
**Роль** отвечает на вопрос «кто ты»: `ROLE_ADMIN`. **Voter** — «можно ли тебе это действие с **этим** объектом»: автор правит свою статью. В Laravel это Policy.

- `supports()` — берётся ли voter за этот вопрос;
- `voteOnAttribute()` — ответ «да» или «нет».

```php
$this->denyAccessUnlessGranted('TASK_EDIT', $task);
```

Когда голосуют несколько, решает стратегия. По умолчанию **affirmative**: хватает одного «за». Поэтому нельзя написать voter, который «запрещает всем, даже если другой разрешил», — для этого нужна стратегия `unanimous`.

Проверка в шаблоне только прячет кнопку. Настоящая проверка — в контроллере или сервисе.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как в Symfony проверить тело JSON-запроса?',
            'source' => 'https://symfony.com/doc/current/controller.html#mapping-request-payload',
            'lesson' => 'symfony/01-basics#Контроллер',
            'a' => <<<'MD'
Описать DTO с правилами и принять его через `#[MapRequestPayload]`:

```php
final readonly class CreateTask
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        public string $title = '',
    ) {}
}

public function create(#[MapRequestPayload] CreateTask $data): JsonResponse
```

Serializer соберёт объект, Validator проверит. При ошибке — `422`. Для параметров адреса есть `#[MapQueryString]` и `#[MapQueryParameter]`.

**Почему DTO, а не сущность.** Сущность не должна даже временно быть в неверном состоянии, а клиент не должен выбирать, какие её поля менять. Это защита от mass assignment.

Правила, которым нужна база, например уникальность, всё равно закрепляют индексом.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Как в Symfony устроены окружения и секреты?',
            'source' => 'https://symfony.com/doc/current/configuration.html',
            'lesson' => 'symfony/01-basics#Окружения и секреты',
            'a' => <<<'MD'
Окружение задаёт `APP_ENV`: `dev`, `test`, `prod`. Для каждого можно менять настройки в `config/packages/<окружение>` или блоком `when@prod`.

Порядок файлов, следующий важнее:

1. `.env` — значения по умолчанию, лежит в git, **без секретов**;
2. `.env.local` — свои значения, в git не попадает;
3. `.env.<окружение>` и `.env.<окружение>.local`.

Настоящие переменные окружения важнее всех файлов. В `test` файл `.env.local` не читается, чтобы тесты у всех шли одинаково.

Секреты для прода — переменные окружения или хранилище `secrets:set`: значения лежат зашифрованными, а ключ расшифровки — только на сервере.

В проде обязательно `APP_DEBUG=0`: иначе страница ошибки покажет код и настройки.
MD,
        ],
        [
            'level' => 'senior',
            'q' => 'Что происходит при компиляции контейнера и зачем нужен compiler pass?',
            'source' => 'https://symfony.com/doc/current/service_container/compiler_passes.html',
            'lesson' => 'symfony/01-basics#Контейнер',
            'a' => <<<'MD'
Symfony собирает описания сервисов, разрешает зависимости, удаляет неиспользуемые и записывает готовый PHP-класс в кеш. На запросе нет ни рефлексии, ни чтения YAML.

**Compiler pass** — код, который меняет описания до записи: например, найти все сервисы с тегом и передать их в один.

Сегодня для сбора по тегу обычно хватает `#[AutowireIterator]`, и свой pass нужен редко: в бандлах или когда надо изменить чужой сервис.

**Следствия:**

- в проде после выкладки кеш собирают заново: `cache:clear`, `cache:warmup`;
- сервис нельзя выбрать по данным запроса на этапе сборки, для этого есть фабрика;
- `%env()%` подставляется при работе, поэтому смена переменной не требует пересборки.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Обработчик Messenger после одной ошибки базы падает на всех следующих сообщениях. Почему?',
            'source' => 'https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/transactions-and-concurrency.html',
            'lesson' => 'symfony/02-doctrine-messenger#Ошибка закрывает EntityManager',
            'a' => <<<'MD'
Если `flush()` завершился ошибкой базы, Doctrine **закрывает** EntityManager: его внутреннее состояние больше не совпадает с базой. Любой следующий вызов даст `EntityManagerClosed`. В FPM это незаметно, потому что процесс закончится вместе с запросом.

**Что сделать:**

- внедрить `ManagerRegistry` и в обработке ошибки вызвать `resetManager()`;
- проверять данные до записи, чтобы ошибок базы почти не было;
- если конфликт ожидаем, писать через DBAL: `INSERT ... ON CONFLICT DO NOTHING`.

Messenger между сообщениями сбрасывает сервисы, которые это поддерживают, поэтому следующее сообщение часто проходит. Но **внутри одного** обработчика, где цикл ловит исключения и идёт дальше, закрытый менеджер сломает все оставшиеся строки.
MD,
        ],
    ],
];
