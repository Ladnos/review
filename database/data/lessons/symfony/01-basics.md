# Symfony после Laravel: контейнер, маршруты, события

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
