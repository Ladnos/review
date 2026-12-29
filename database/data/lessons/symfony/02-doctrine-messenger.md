# Doctrine, Messenger и права доступа

## Data Mapper вместо Active Record

Сущность Doctrine — обычный класс: она ничего не знает о базе и не умеет `save()`. Сохраняет её **EntityManager**.

```php
#[ORM\Entity(repositoryClass: TaskRepository::class)]
class Task
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'tasks')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Project $project = null;

    public function __construct(
        #[ORM\Column(length: 200)]
        private string $title,
    ) {}

    public function rename(string $title): void
    {
        $this->title = $title;
    }
}
```

```php
$task = $tasks->find(1);
$task->rename('Новое имя');
$em->flush();              // UPDATE уйдёт сам: persist() для найденной сущности не нужен
```

- **Identity map.** Два `find(1)` вернут один и тот же объект.
- **Unit of Work.** `flush()` сравнивает объекты с исходным состоянием и отправляет все изменения одной транзакцией.
- `persist()` только говорит «следи за новым объектом». Запись происходит на `flush()`.
- Не вызывайте `flush()` в цикле: каждый вызов — отдельная транзакция и проверка всех загруженных объектов.

## N+1

Связи загружаются лениво. Три задачи с тремя проектами — это четыре запроса. Лечится соединением **с выборкой**:

```php
return $this->createQueryBuilder('t')
    ->addSelect('p')                 // без этой строки JOIN есть, а N+1 остаётся
    ->join('t.project', 'p')
    ->andWhere('t.done = :done')
    ->setParameter('done', false)
    ->getQuery()
    ->getResult();
```

Число запросов видно в панели Doctrine в Profiler. Две оговорки. `JOIN` со **списком** размножает строки, поэтому `setMaxResults(20)` вернёт меньше объектов, чем ждали: нужен `Paginator`. А `fetch: 'EAGER'` в сущности загрузит связь везде, даже где она не нужна.

## Ошибка закрывает EntityManager

Если `flush()` упал на ошибке базы, EntityManager **закрывается** и больше не работает. В обычном запросе это незаметно, а долгоживущему процессу нужен `ManagerRegistry::resetManager()`. Для больших загрузок вызывайте `clear()` каждые несколько сотен записей, иначе память растёт.

Почему так: после сбоя объекты в памяти и строки в базе расходятся, и Doctrine отказывается гадать. Messenger между сообщениями сбрасывает сервисы, поэтому следующее сообщение обычно проходит. Но если **внутри одного** обработчика цикл ловит исключение и идёт дальше, все оставшиеся строки упадут с `EntityManagerClosed`. Ожидаемый конфликт лучше решить запросом `INSERT ... ON CONFLICT DO NOTHING` через DBAL.

## Messenger

```php
#[AsMessage('async')]
final readonly class TaskCreated
{
    public function __construct(public int $taskId) {}
}

#[AsMessageHandler]
final readonly class TaskCreatedHandler
{
    public function __construct(private TaskRepository $tasks) {}

    public function __invoke(TaskCreated $message): void
    {
        $task = $this->tasks->find($message->taskId);
        if ($task === null) {
            return; // задачу успели удалить
        }
        // ...
    }
}
```

Отправка: `$bus->dispatch(new TaskCreated($id))`. Обработка: `php bin/console messenger:consume async --time-limit=3600`.

- Без транспорта обработчик выполняется **сразу**, в том же запросе.
- По умолчанию три повтора: примерно через 1, 2 и 4 секунды. Потом сообщение уходит в `failure_transport`, если он настроен; вернуть его — `messenger:failed:retry`.
- Доставка возможна дважды, поэтому обработчик должен быть идемпотентным.
- В сообщении передавайте id, а не сущность.
- После выкладки — `messenger:stop-workers`; заново их поднимет Supervisor.

Ошибка, которую повтор не исправит, бросает `UnrecoverableMessageHandlingException`: повторов не будет. Если `failure_transport` не настроен, после последней попытки сообщение **пропадает**.

## Voter

```php
final class TaskVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'TASK_EDIT' && $subject instanceof Task;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return $subject->isOwnedBy($token->getUser());
    }
}
```

В контроллере: `$this->denyAccessUnlessGranted('TASK_EDIT', $task)`. Если голосуют несколько voter, по умолчанию хватает **одного** «за» (стратегия affirmative).

**Роль или voter.** Роль отвечает «кто ты»: `ROLE_ADMIN`. Voter отвечает «можно ли тебе это с **этой** записью», как Policy в Laravel. При affirmative нельзя написать voter, который запрещает всем: другой его перевесит. Для запрета нужна стратегия `unanimous`. Проверка в шаблоне только прячет кнопку, настоящая — в контроллере или сервисе.

## Проверь себя

1. Почему после `rename()` не нужен `persist()`?
2. Запрос делает `JOIN`, а N+1 остался. Что забыли?
3. Воркер после одной ошибки базы падает на каждом сообщении. Почему?

## Источники

- [Doctrine в Symfony](https://symfony.com/doc/current/doctrine.html)
- [Работа с объектами в Doctrine](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/working-with-objects.html)
- [Messenger](https://symfony.com/doc/current/messenger.html)
- [Voters](https://symfony.com/doc/current/security/voters.html)
