# RabbitMQ: из чего состоит

## Зачем очередь

- Ответить пользователю сразу, тяжёлое сделать потом.
- Пережить всплеск: сообщения подождут.
- Развязать сервисы: отправитель не знает получателей.

Цена: результат появится не сразу, доставка бывает повторной, систему сложнее отлаживать.

## Путь сообщения

**Producer → Exchange → (binding) → Queue → Consumer**

Отправитель никогда не пишет прямо в очередь. Даже «прямая» отправка идёт через безымянный exchange, который связан с каждой очередью по её имени.

| Exchange | Куда попадёт |
|---|---|
| direct | ключ совпал полностью |
| topic | ключ подошёл под шаблон: `*` — одно слово, `#` — ноль или больше |
| fanout | во все связанные очереди |
| headers | по заголовкам |

Если подходящей очереди нет, сообщение **молча пропадёт**. Помогает флаг `mandatory` или alternate exchange.

## Одно событие — разные получатели

Очередь делят **одинаковые** потребители: каждое сообщение получит один из них. Если событие нужно и складу, и почте, создают **две очереди**.

## Чтобы не потерять

Нужны все четыре условия:

1. очередь `durable`;
2. сообщение `persistent`;
3. publisher confirms: брокер подтвердил приём;
4. ручной `ack` **после** выполнения работы.

Для важных данных берут quorum-очередь: копии хранятся на нескольких узлах.

## Потребитель

```python
import pika

connection = pika.BlockingConnection(pika.ConnectionParameters("localhost"))
channel = connection.channel()
channel.queue_declare("orders", durable=True, arguments={"x-queue-type": "quorum"})
channel.basic_qos(prefetch_count=10)

def handle(ch, method, properties, body):
    process(body)
    ch.basic_ack(method.delivery_tag)

channel.basic_consume("orders", handle)
channel.start_consuming()
```

`prefetch` — сколько неподтверждённых сообщений дать одному потребителю. Без ограничения один заберёт всё, остальные будут простаивать.

## Попробовать

```bash
docker run --rm -p 5672:5672 -p 15672:15672 rabbitmq:4-management
```

Панель: http://localhost:15672, логин и пароль `guest`.

## Проверь себя

1. Какие очереди получат `order.paid.vip`, если шаблоны `order.*`, `order.#`, `#.vip`? (Вторая и третья.)
2. Потребитель упал до `ack`. Что станет с сообщением?
3. Чем RabbitMQ отличается от Kafka?

## Источники

- [Модель AMQP](https://www.rabbitmq.com/tutorials/amqp-concepts)
- [Уроки RabbitMQ](https://www.rabbitmq.com/tutorials)
