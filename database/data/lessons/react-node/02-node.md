# Node.js: Express и NestJS

## Один поток и event loop

Node.js выполняет ваш JavaScript в **одном потоке** и не ждёт сеть и диск: пока идёт запрос к базе, поток занят другими клиентами. Обратная сторона: тяжёлое вычисление останавливает всех сразу. Его выносят в `worker_threads`, очередь или отдельный сервис.

Готовые ответы сети разбирает event loop, а файлы, DNS и часть криптографии уходят в пул из четырёх потоков libuv.

**Что остановит сервер целиком:** `JSON.parse` огромного файла, `readFileSync` и `pbkdf2Sync` в обработчике, цикл по миллиону записей, тяжёлое регулярное выражение. В это время не ответит даже проверка здоровья. Большие данные читают потоками (streams).

## Express

Минимальный фреймворк: маршруты и middleware.

```js
import express from 'express';

const app = express();
app.use(express.json());

app.get('/tasks/:id', async (req, res) => {
    const task = await store.find(req.params.id);
    if (!task) {
        return res.status(404).json({ error: 'Не найдено' });
    }
    res.json(task);
});

app.use((error, req, res, next) => {
    console.error(error);
    res.status(500).json({ error: 'Внутренняя ошибка' });
});

app.listen(3000);
```

- Обработчик ошибок узнают по **четырём** параметрам, его ставят последним.
- В Express 5 ошибка из `async`-обработчика попадает туда сама. В Express 4 нужно ловить её и вызывать `next(error)`, иначе запрос повиснет.
- Проверки данных нет: добавляют, например, Zod.

## NestJS

Каркас для больших приложений на TypeScript: модули, контроллеры, сервисы и контейнер зависимостей. По устройству близок к Symfony и Laravel.

```ts
@Controller('tasks')
export class TaskController {
    constructor(private readonly tasks: TaskService) {}

    @Get(':id')
    show(@Param('id', ParseIntPipe) id: number) {
        return this.tasks.findOrFail(id);
    }

    @Post()
    create(@Body() data: CreateTaskDto) {
        return this.tasks.create(data);
    }
}
```

Порядок обработки: middleware → guard (можно ли) → interceptor → pipe (проверка и преобразование) → контроллер → interceptor → фильтр ошибок, если она случилась.

Провайдеры по умолчанию **одни на приложение**. Данные пользователя в их полях хранить нельзя: процесс живёт долго, и они попадут к другому. Та же ошибка, что с singleton в Octane.

**Что выбрать.** Express — для небольшого сервиса: структуру придумываете сами. NestJS — когда команда большая и проекты должны быть похожи друг на друга; внутри него по умолчанию тот же Express. Типы TypeScript данные **не проверяют**: нужен `ValidationPipe` или Zod.

## Чем это отличается от PHP

| PHP-FPM | Node.js |
| --- | --- |
| Память очищается после запроса | Процесс живёт долго, утечки копятся |
| Один воркер — один запрос | Один процесс — тысячи соединений |
| Тяжёлый расчёт задержит один запрос | Задержит всех |
| WebSocket отдельно: Reverb, Swoole | Естественная задача |

Чтобы занять все ядра, запускают несколько процессов: копии контейнера или `cluster`.

## Проверь себя

1. Почему синхронный `JSON.parse` файла на 200 МБ опасен для сервера?
2. Чем обработчик ошибок в Express отличается от обычного middleware?
3. Когда вместо Laravel вы взяли бы Node.js?

## Источники

- [Не блокируйте event loop](https://nodejs.org/en/learn/asynchronous-work/dont-block-the-event-loop)
- [Express: обработка ошибок](https://expressjs.com/en/guide/error-handling.html)
- [NestJS: порядок обработки запроса](https://docs.nestjs.com/faq/request-lifecycle)
- [NestJS: области жизни провайдеров](https://docs.nestjs.com/fundamentals/injection-scopes)
