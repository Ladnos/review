# Symfony после Laravel: контейнер, маршруты, события

## Symfony и Laravel: что общего

Laravel собран поверх компонентов Symfony, поэтому `Request`, `Response` и консоль вам уже знакомы. Отличается подход: в Symfony меньше «магии» и больше явных зависимостей. Проверено на Symfony 7.4 LTS; в 8.x эти примеры выглядят так же.

| Laravel | Symfony |
| --- | --- |
| `php artisan` | `php bin/console` |
| Service Provider | `config/services.yaml` и атрибуты |
| Фасады | Нет, только внедрение зависимостей |
| Eloquent (Active Record) | Doctrine (Data Mapper) |
| Form Request | DTO с правилами и `#[MapRequestPayload]` |
| Middleware | События ядра (`kernel.request`, `kernel.response`) |
| Policy | Voter |
| Queue и Job | Messenger: сообщение и обработчик |
| Blade | Twig |

**Как сравнить их на собеседовании.** Laravel опирается на соглашения и быстро стартует. Symfony просит описать всё явно, зато в большом проекте с долгой жизнью связи видны, а ошибки зависимостей находятся при сборке. Данные: у Eloquent модель сохраняет себя сама, в Doctrine сущность о базе не знает. Поддержка: у Symfony есть версии LTS, 7.4 получает исправления до ноября 2028 года, а безопасность — до ноября 2029. Хорошо спроектировать приложение можно на обоих.

## Контроллер

```php
#[Route('/api/tasks')]
final class TaskController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    #[Route('/{id<\d+>}', methods: ['GET'])]
    public function show(Task $task): JsonResponse
    {
        return $this->json($this->present($task));
    }

    #[Route('', methods: ['POST'])]
    public function create(#[MapRequestPayload] CreateTask $data): JsonResponse
    {
        $task = new Task($data->title);
        $this->em->persist($task);
        $this->em->flush();

        return $this->json($this->present($task), 201);
    }

    /** @return array{id: int, title: string} */
    private function present(Task $task): array
    {
        return ['id' => $task->getId(), 'title' => $task->getTitle()];
    }
}

final readonly class CreateTask
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        public string $title = '',
    ) {}
}
```

**Почему проверяют DTO, а не сущность.** Serializer собирает объект из JSON, Validator проверяет его по атрибутам. Сущность даже на миг не должна быть в неверном состоянии, а клиент не должен выбирать, какие её поля менять. Для параметров адреса есть `#[MapQueryString]` и `#[MapQueryParameter]`. Уникальность всё равно закрепляют индексом в базе.

- `Task $task` найдётся по `{id}`; если записи нет, ответ — `404`.
- `#[MapRequestPayload]` превращает JSON в объект и проверяет его; при ошибке — `422`.

## Контейнер

Почти всё делают две настройки в `services.yaml`:

- **autowire** — подставляет зависимости по типам в конструкторе;
- **autoconfigure** — сам помечает классы: команда, подписчик, обработчик сообщений.

Скалярное значение тип не подскажет, его указывают явно:

```php
public function __construct(
    private LoggerInterface $logger,
    #[Autowire('%env(API_KEY)%')]
    private string $apiKey,
) {}
```

**Главные отличия от Laravel.** Контейнер **компилируется** в PHP-код заранее, поэтому нехватка зависимости видна при сборке, а не на запросе пользователя. Сервисы **приватные**: взять их через `$container->get()` нельзя. Каждый сервис по умолчанию **один на контейнер**, как `singleton`.

**Когда типа мало.** У интерфейса две реализации — укажите нужную: `#[Autowire(service: '...')]` или псевдоним `#[AsAlias]`. Нужны все сразу — `#[AutowireIterator(Exporter::class)] iterable $exporters`: новый класс подхватится сам, получается готовая Strategy.

**Почему нельзя `$container->get()`.** Приватность сделана намеренно. Контейнер при сборке видит, кто от кого зависит, выбрасывает неиспользуемые сервисы и встраивает остальные. Запрос по имени из середины метода эту картину ломает и прячет зависимость. В тестах есть `static::getContainer()`, который открывает и приватные сервисы.

**Что происходит при сборке.** Symfony собирает описания сервисов, разрешает зависимости и пишет готовый PHP-класс в кеш. На запросе нет ни рефлексии, ни чтения YAML. **Compiler pass** — ваш код, который меняет описания до записи, например собирает все сервисы с тегом в один. Сейчас для этого обычно хватает `#[AutowireIterator]`, а свой pass пишут в бандлах. Следствие: после выкладки кеш собирают заново (`cache:clear`, `cache:warmup`), но `%env(...)%` читается при работе, и смена переменной пересборки не требует.

## Путь запроса

1. `kernel.request` — маршрутизация, проверка доступа. Слушатель может сразу вернуть ответ.
2. `kernel.controller` и `kernel.controller_arguments` — выбран контроллер, готовы его аргументы.
3. Контроллер. Вернул не `Response` — сработает `kernel.view`.
4. `kernel.response` — можно изменить ответ.
5. `kernel.terminate` — работа после отправки ответа.

Исключение в любом месте приводит к `kernel.exception`.

```php
final class RequestIdListener
{
    #[AsEventListener]
    public function onResponse(ResponseEvent $event): void
    {
        if ($event->isMainRequest()) {
            $event->getResponse()->headers->set('X-Request-Id', bin2hex(random_bytes(8)));
        }
    }
}
```

Порядок слушателей задаёт приоритет: больше число — раньше. Внутренние подзапросы проходят те же события, поэтому в примере стоит проверка `isMainRequest()`. В Laravel эту работу делают middleware.

## Окружения и секреты

`APP_ENV` выбирает окружение: `dev`, `test` или `prod`. Настройки меняют в `config/packages/<окружение>` или блоком `when@prod`.

Файлы читаются по порядку, следующий важнее: `.env` (лежит в git, **без секретов**), `.env.local` (ваши значения, в git не попадает), `.env.<окружение>`, `.env.<окружение>.local`. Настоящая переменная окружения важнее любого файла. В `test` файл `.env.local` пропускают, чтобы тесты у всех шли одинаково.

Секреты прода лежат в переменных окружения или в хранилище `secrets:set`: в git попадает зашифрованное, ключ есть только на сервере. И обязательно `APP_DEBUG=0`: иначе страница ошибки покажет код и настройки.

## Чем пользоваться каждый день

`debug:router`, `debug:autowiring`, `debug:container`, `debug:event-dispatcher`, `lint:container`, `make:entity`, `make:controller`.

## Проверь себя

1. Почему ошибка в зависимостях Symfony обнаруживается раньше, чем в Laravel?
2. Чем autowire отличается от autoconfigure?
3. Нужно добавить заголовок ко всем ответам. Какое событие взять?

## Источники

- [Service Container](https://symfony.com/doc/current/service_container.html)
- [Controller](https://symfony.com/doc/current/controller.html)
- [HttpKernel и события](https://symfony.com/doc/current/components/http_kernel.html)
- [Версии и поддержка](https://symfony.com/releases)
- [Настройки и окружения](https://symfony.com/doc/current/configuration.html)
- [Compiler pass](https://symfony.com/doc/current/service_container/compiler_passes.html)
