<?php

/**
 * План на 13 недель: 6 дней в неделю, около 5 часов в день.
 *
 * День: title, lessons (уроки), tasks (задания), topics (темы новых вопросов на сегодня), do (что ещё сделать руками).
 * PHP, Laravel и базы появляются в topics с первой недели, чтобы не забывались, пока идут Python и Go.
 */
return [
    'schedule' => [
        ['minutes' => 40, 'title' => 'Повторение', 'text' => 'Вопросы, которым сегодня подошёл срок. Отвечайте вслух, без подглядывания.'],
        ['minutes' => 70, 'title' => 'Теория', 'text' => 'Урок дня. Каждый пример наберите руками и измените.'],
        ['minutes' => 130, 'title' => 'Практика', 'text' => 'Задания дня и проект. Застряли на 20 минут — берите подсказку.'],
        ['minutes' => 45, 'title' => 'Проверка с Claude', 'text' => 'Новые вопросы по темам дня и разбор решений.'],
        ['minutes' => 15, 'title' => 'Итог', 'text' => 'Запишите три мысли: что понял, где ошибся, что повторить.'],
    ],
    'weeks' => [
        [
            'title' => 'Python: основа языка',
            'goal' => 'Свободно пишете функции и работаете с коллекциями, не заглядывая в синтаксис.',
            'project' => 'Консольный учёт расходов: добавить, показать по категориям, сохранить в JSON.',
            'days' => [
                ['title' => 'Запуск, типы, строки', 'lessons' => ['python/01-start'], 'tasks' => ['python/clock-angle'], 'topics' => ['python', 'php'], 'do' => 'Поставьте Python и редактор, создайте venv, напишите 10 мелких скриптов по примерам урока.'],
                ['title' => 'Коллекции', 'lessons' => ['python/02-collections'], 'tasks' => ['python/first-unique'], 'topics' => ['python', 'laravel'], 'do' => 'Решите «две суммы» по памяти. Сравните время поиска в list и set на миллионе элементов.'],
                ['title' => 'Алгоритмы на коллекциях', 'lessons' => [], 'tasks' => ['python/merge-intervals', 'python/top-urls'], 'topics' => ['python', 'db'], 'do' => 'Начните проект: добавление расхода и вывод списка.'],
                ['title' => 'Функции и замыкания', 'lessons' => ['python/03-functions'], 'tasks' => ['python/flatten'], 'topics' => ['python', 'oop'], 'do' => 'Напишите по памяти декоратор, который измеряет время.'],
                ['title' => 'Декораторы на практике', 'lessons' => [], 'tasks' => ['python/retry'], 'topics' => ['python', 'laravel'], 'do' => 'Проект: группировка по категориям и сохранение в JSON.'],
                ['title' => 'Итог недели', 'lessons' => [], 'tasks' => [], 'topics' => ['python', 'php'], 'do' => 'Доделайте проект. Расскажите вслух за 5 минут, как он устроен. Перерешайте самое трудное задание недели с чистого листа.'],
            ],
        ],
        [
            'title' => 'Python: классы, генераторы, тесты',
            'goal' => 'Пишете код, который можно тестировать, и сами пишете тесты.',
            'project' => 'Перепишите учёт расходов на классы, добавьте тесты pytest и чтение CSV генератором.',
            'days' => [
                ['title' => 'Итераторы и генераторы', 'lessons' => ['python/04-iterators'], 'tasks' => ['python/sync-batches'], 'topics' => ['python', 'laravel'], 'do' => 'Прочитайте большой CSV построчно и сравните память с чтением целиком.'],
                ['title' => 'Классы и dataclass', 'lessons' => ['python/05-classes'], 'tasks' => [], 'topics' => ['python', 'oop'], 'do' => 'Перепишите проект на классы: модель расхода, хранилище, отчёт.'],
                ['title' => 'Структуры данных своими руками', 'lessons' => [], 'tasks' => ['python/lru-cache'], 'topics' => ['python', 'patterns'], 'do' => 'Решите LRU двумя способами: через OrderedDict и через двусвязный список.'],
                ['title' => 'Исключения, логи, pytest', 'lessons' => ['python/06-errors-tests'], 'tasks' => [], 'topics' => ['python', 'php'], 'do' => 'Покройте проект тестами: обычный случай, пустые данные, битый файл.'],
                ['title' => 'Ограничение частоты', 'lessons' => [], 'tasks' => ['python/rate-limiter'], 'topics' => ['python', 'http'], 'do' => 'Объясните вслух разницу fixed window, sliding window и token bucket.'],
                ['title' => 'Итог недели', 'lessons' => [], 'tasks' => ['python/review-report'], 'topics' => ['python', 'db'], 'do' => 'Доделайте проект и выложите на GitHub с README.'],
            ],
        ],
        [
            'title' => 'Python: asyncio и веб',
            'goal' => 'Объясняете GIL, выбираете между потоками и asyncio, пишете небольшой API.',
            'project' => 'API учёта расходов на FastAPI с базой, валидацией и тестами.',
            'days' => [
                ['title' => 'Потоки, процессы, GIL', 'lessons' => ['python/07-concurrency'], 'tasks' => [], 'topics' => ['python', 'laravel'], 'do' => 'Измерьте одну и ту же работу в потоках и процессах: ожидание и вычисления.'],
                ['title' => 'asyncio руками', 'lessons' => [], 'tasks' => ['python/async-limit'], 'topics' => ['python', 'http'], 'do' => 'Напишите проверку списка сайтов с ограничением и таймаутом.'],
                ['title' => 'FastAPI', 'lessons' => ['python/08-web-db'], 'tasks' => [], 'topics' => ['python', 'security'], 'do' => 'Проект: три метода API, валидация, документация на /docs.'],
                ['title' => 'База и транзакции', 'lessons' => [], 'tasks' => [], 'topics' => ['python', 'db'], 'do' => 'Проект: подключите базу, вынесите запросы в отдельный слой, проверьте защиту от инъекций.'],
                ['title' => 'Тесты API', 'lessons' => [], 'tasks' => [], 'topics' => ['python', 'laravel'], 'do' => 'Проект: тесты через TestClient на 201, 404 и 422. Перерешайте две задачи Python с чистого листа.'],
                ['title' => 'Рубеж: Python', 'lessons' => [], 'tasks' => [], 'topics' => ['python'], 'do' => 'Мок-собеседование с Claude только по Python, 45 минут. Выпишите три слабых места.'],
            ],
        ],
        [
            'title' => 'Go: основа языка',
            'goal' => 'Пишете простые программы, понимаете срезы, указатели и интерфейсы.',
            'project' => 'Консольный список дел на Go с хранением в JSON и тестами.',
            'days' => [
                ['title' => 'Первая программа, типы, ошибки', 'lessons' => ['go/01-start'], 'tasks' => ['go/monotonic-power'], 'topics' => ['go', 'python'], 'do' => 'Пройдите первые два раздела A Tour of Go.'],
                ['title' => 'Срезы, map, строки', 'lessons' => ['go/02-slices-maps'], 'tasks' => ['go/reverse-words'], 'topics' => ['go', 'laravel'], 'do' => 'Нарисуйте на бумаге, что происходит с массивом при append.'],
                ['title' => 'Алгоритмы на срезах', 'lessons' => [], 'tasks' => ['go/cinema-seats', 'go/compress-ranges'], 'topics' => ['go', 'php'], 'do' => 'Решите те же задачи на Python и сравните код.'],
                ['title' => 'Структуры и интерфейсы', 'lessons' => ['go/03-structs-interfaces'], 'tasks' => [], 'topics' => ['go', 'oop'], 'do' => 'Проект: структура задачи и интерфейс хранилища с двумя реализациями.'],
                ['title' => 'Ошибки и тесты', 'lessons' => ['go/04-errors-tests'], 'tasks' => [], 'topics' => ['go', 'python'], 'do' => 'Проект: табличные тесты и обёрнутые ошибки.'],
                ['title' => 'Итог недели', 'lessons' => [], 'tasks' => [], 'topics' => ['go', 'laravel'], 'do' => 'Доделайте проект. Расскажите вслух, чем интерфейсы Go отличаются от PHP.'],
            ],
        ],
        [
            'title' => 'Go: конкурентность',
            'goal' => 'Пишете код с горутинами без гонок и утечек и доказываете это тестами.',
            'project' => 'Параллельный загрузчик: список адресов, ограничение, таймаут, отчёт.',
            'days' => [
                ['title' => 'Горутины и каналы', 'lessons' => ['go/05-goroutines'], 'tasks' => ['go/merge-channels'], 'topics' => ['go', 'python'], 'do' => 'Запустите примеры урока и сломайте их: уберите close, буфер, Wait.'],
                ['title' => 'Мьютексы и context', 'lessons' => ['go/06-sync-context'], 'tasks' => ['go/slow-call'], 'topics' => ['go', 'db'], 'do' => 'Напишите счётчик с гонкой и найдите её через -race.'],
                ['title' => 'Поиск ошибок', 'lessons' => [], 'tasks' => ['go/find-race', 'go/ttl-cache'], 'topics' => ['go', 'laravel'], 'do' => 'Объясните вслух, как закончится каждая горутина в вашем коде.'],
                ['title' => 'Worker pool', 'lessons' => [], 'tasks' => ['go/worker-pool'], 'topics' => ['go', 'architecture'], 'do' => 'Перепишите пул по памяти второй раз.'],
                ['title' => 'Сеть с ограничением', 'lessons' => [], 'tasks' => ['go/url-checker'], 'topics' => ['go', 'http'], 'do' => 'Доведите решение до проекта недели: флаги командной строки и отчёт.'],
                ['title' => 'Итог недели', 'lessons' => [], 'tasks' => ['go/token-bucket'], 'topics' => ['go', 'python'], 'do' => 'Сравните свой token bucket с решением на Python.'],
            ],
        ],
        [
            'title' => 'Go: сервисы',
            'goal' => 'Собираете HTTP-сервис с базой, корректной остановкой и тестами.',
            'project' => 'Сокращатель ссылок на Go.',
            'days' => [
                ['title' => 'HTTP и база', 'lessons' => ['go/07-http-db'], 'tasks' => ['go/http-api'], 'topics' => ['go', 'http'], 'do' => 'Добавьте в свой сервис логирование запросов и таймауты.'],
                ['title' => 'Под капотом', 'lessons' => ['go/08-runtime'], 'tasks' => ['go/load-balancer'], 'topics' => ['go', 'laravel'], 'do' => 'Снимите профиль любой своей программы через pprof.'],
                ['title' => 'Код-ревью и старт проекта', 'lessons' => [], 'tasks' => ['go/review-handler', 'architecture/project-link-shortener'], 'topics' => ['go', 'security'], 'do' => 'Проект: таблица, создание ссылки, переход.'],
                ['title' => 'Проект: тесты', 'lessons' => [], 'tasks' => [], 'topics' => ['go', 'db'], 'do' => 'Проект: тесты обработчиков, совпадение кода, статистика переходов.'],
                ['title' => 'Проект: запуск', 'lessons' => [], 'tasks' => [], 'topics' => ['go', 'devops'], 'do' => 'Проект: Docker Compose, корректная остановка, README.'],
                ['title' => 'Рубеж: Go', 'lessons' => [], 'tasks' => [], 'topics' => ['go'], 'do' => 'Мок-собеседование с Claude только по Go, 45 минут. Выпишите три слабых места.'],
            ],
        ],
        [
            'title' => 'SQL: запросы любой сложности',
            'goal' => 'Пишете соединения, группировки и оконные функции без подсказок.',
            'project' => 'Свой файл с 15 решёнными запросами и объяснением каждого.',
            'days' => [
                ['title' => 'JOIN и NULL', 'lessons' => ['db/01-select'], 'tasks' => ['db/users-without-orders', 'db/above-manager'], 'topics' => ['db', 'python'], 'do' => 'Разверните учебную базу. Проверьте каждый пример урока.'],
                ['title' => 'Группировки', 'lessons' => [], 'tasks' => ['db/city-revenue', 'db/cancelled-share'], 'topics' => ['db', 'go'], 'do' => 'Сломайте запросы: перенесите условие из ON в WHERE, посмотрите на разницу.'],
                ['title' => 'Окна', 'lessons' => ['db/02-windows-cte'], 'tasks' => ['db/top-salaries', 'db/second-salary'], 'topics' => ['db', 'laravel'], 'do' => 'Напишите один запрос с row_number, rank и dense_rank и объясните разницу.'],
                ['title' => 'Отчёты по времени', 'lessons' => [], 'tasks' => ['db/monthly-revenue', 'db/moving-sum'], 'topics' => ['db', 'python'], 'do' => 'Повторите запросы завтрашним утром по памяти.'],
                ['title' => 'Иерархии и первые записи', 'lessons' => [], 'tasks' => ['db/subordinates', 'db/first-order'], 'topics' => ['db', 'go'], 'do' => 'Решите первый заказ двумя способами: DISTINCT ON и row_number.'],
                ['title' => 'Продуктовая аналитика', 'lessons' => [], 'tasks' => ['db/longest-streak', 'db/retention', 'db/funnel'], 'topics' => ['db', 'php'], 'do' => 'Объясните вслух приём gaps and islands.'],
            ],
        ],
        [
            'title' => 'PostgreSQL и Redis: скорость и надёжность',
            'goal' => 'Читаете EXPLAIN, выбираете индекс, защищаетесь от гонок.',
            'project' => 'Таблица на миллион строк: три медленных запроса, индексы, замеры до и после.',
            'days' => [
                ['title' => 'Индексы и EXPLAIN', 'lessons' => ['db/03-indexes'], 'tasks' => ['db/index-not-used'], 'topics' => ['db', 'go'], 'do' => 'Создайте миллион строк через generate_series и начните проект.'],
                ['title' => 'Пагинация и дубли', 'lessons' => [], 'tasks' => ['db/keyset-pagination', 'db/dedupe-emails'], 'topics' => ['db', 'python'], 'do' => 'Измерьте OFFSET 900000 и keyset на своей таблице.'],
                ['title' => 'Транзакции и блокировки', 'lessons' => ['db/04-transactions'], 'tasks' => ['db/transfer-race'], 'topics' => ['db', 'laravel'], 'do' => 'Откройте два окна psql и вызовите lost update и deadlock своими руками.'],
                ['title' => 'Проектирование схемы', 'lessons' => ['db/05-design-scale'], 'tasks' => [], 'topics' => ['db', 'architecture'], 'do' => 'Спроектируйте схему интернет-магазина и попросите Claude её раскритиковать.'],
                ['title' => 'Redis и кеш', 'lessons' => ['db/06-redis'], 'tasks' => [], 'topics' => ['db', 'go'], 'do' => 'Добавьте кеш в сокращатель ссылок и проверьте, что он работает без Redis.'],
                ['title' => 'Рубеж: базы данных', 'lessons' => [], 'tasks' => [], 'topics' => ['db'], 'do' => 'Мок-собеседование с Claude по SQL: три запроса на время и 15 минут теории.'],
            ],
        ],
        [
            'title' => 'PHP, ООП и паттерны',
            'goal' => 'Объясняете устройство PHP и применяете паттерны к месту.',
            'project' => 'Мини-фреймворк: маршруты, контейнер, middleware.',
            'days' => [
                ['title' => 'Современный PHP', 'lessons' => ['php/01-modern'], 'tasks' => ['php/money'], 'topics' => ['php', 'python'], 'do' => 'Ответьте на все вопросы раздела PHP, отметьте неуверенные.'],
                ['title' => 'Генераторы и память', 'lessons' => ['php/02-runtime'], 'tasks' => ['php/csv-generator'], 'topics' => ['php', 'go'], 'do' => 'Посчитайте, сколько воркеров FPM поместится в 4 ГБ памяти.'],
                ['title' => 'SOLID и паттерны', 'lessons' => ['architecture/01-code'], 'tasks' => [], 'topics' => ['oop', 'patterns'], 'do' => 'Найдите в своём старом коде по одному примеру на каждый принцип.'],
                ['title' => 'Middleware изнутри', 'lessons' => [], 'tasks' => ['php/pipeline'], 'topics' => ['patterns', 'laravel'], 'do' => 'Проект: маршруты и конвейер.'],
                ['title' => 'Контейнер изнутри', 'lessons' => [], 'tasks' => ['php/container'], 'topics' => ['oop', 'laravel'], 'do' => 'Проект: подключите контейнер к маршрутам.'],
                ['title' => 'Итог недели', 'lessons' => [], 'tasks' => [], 'topics' => ['php', 'patterns', 'db'], 'do' => 'Доделайте проект. Мок-собеседование по PHP и ООП на 30 минут.'],
            ],
        ],
        [
            'title' => 'Laravel',
            'goal' => 'Проходите код-ревью и задачу уровня прошлого собеседования.',
            'project' => 'Запись на консультации: Laravel и Vue.',
            'days' => [
                ['title' => 'Запрос и контейнер', 'lessons' => ['laravel/01-request'], 'tasks' => ['laravel/n-plus-one-review'], 'topics' => ['laravel', 'go'], 'do' => 'Найдите в исходниках Laravel, где вызываются boot и register.'],
                ['title' => 'Eloquent', 'lessons' => ['laravel/02-eloquent'], 'tasks' => ['laravel/courier-backend-audit'], 'topics' => ['laravel', 'db'], 'do' => 'Запишите свой аудит на диктофон и уложитесь в 10 минут.'],
                ['title' => 'Очереди и тесты', 'lessons' => ['laravel/03-queues-tests'], 'tasks' => ['laravel/courier-backend-fix'], 'topics' => ['laravel', 'python'], 'do' => 'Проверьте решение тестами, в том числе со сломанным сервисом.'],
                ['title' => 'Проект: запись', 'lessons' => [], 'tasks' => ['laravel/project-booking'], 'topics' => ['laravel', 'security'], 'do' => 'Проект: слоты, запись, защита от гонки, политики.'],
                ['title' => 'Проект: очереди и письма', 'lessons' => [], 'tasks' => [], 'topics' => ['laravel', 'patterns'], 'do' => 'Проект: письмо после фиксации, напоминание, тесты.'],
                ['title' => 'Рубеж: Laravel', 'lessons' => [], 'tasks' => [], 'topics' => ['laravel'], 'do' => 'Проект: интерфейс и README. Мок-собеседование по Laravel на 45 минут.'],
            ],
        ],
        [
            'title' => 'RabbitMQ и WebSocket',
            'goal' => 'Проектируете обмен событиями без потерь и рассылку в реальном времени.',
            'project' => 'Итоговый сервис доставки: Laravel отправляет события, Go их принимает.',
            'days' => [
                ['title' => 'RabbitMQ: основа', 'lessons' => ['rabbitmq/01-basics'], 'tasks' => [], 'topics' => ['rabbitmq', 'go'], 'do' => 'Поднимите RabbitMQ в Docker, пройдите первые пять официальных уроков на Python или Go.'],
                ['title' => 'Надёжность', 'lessons' => ['rabbitmq/02-reliability'], 'tasks' => ['rabbitmq/idempotent-consumer'], 'topics' => ['rabbitmq', 'db'], 'do' => 'Убейте потребителя посреди работы и посмотрите, что станет с сообщением.'],
                ['title' => 'Схема обмена', 'lessons' => [], 'tasks' => ['rabbitmq/order-topology', 'architecture/project-courier'], 'topics' => ['rabbitmq', 'laravel'], 'do' => 'Проект: API заказов и таблица outbox.'],
                ['title' => 'WebSocket', 'lessons' => ['websockets/01-websocket'], 'tasks' => ['websockets/hub'], 'topics' => ['websockets', 'go'], 'do' => 'Проект: потребитель событий на Go.'],
                ['title' => 'Рассылка в реальном времени', 'lessons' => [], 'tasks' => [], 'topics' => ['websockets', 'security'], 'do' => 'Проект: рассылка координат, переподключение клиента, проверка Origin.'],
                ['title' => 'Итог недели', 'lessons' => [], 'tasks' => [], 'topics' => ['rabbitmq', 'websockets'], 'do' => 'Проект: проверьте повторную доставку и падение каждой части по очереди.'],
            ],
        ],
        [
            'title' => 'Фронтенд, HTTP, Docker',
            'goal' => 'Закрываете вторую половину fullstack: JavaScript, Vue, безопасность, выкладка.',
            'project' => 'Сервис доставки: интерфейс на Vue, Docker Compose, CI.',
            'days' => [
                ['title' => 'JavaScript', 'lessons' => ['vue-js/01-javascript'], 'tasks' => ['vue-js/event-emitter', 'vue-js/debounce'], 'topics' => ['vue-js', 'python'], 'do' => 'Предскажите вывод пяти примеров на event loop, потом запустите.'],
                ['title' => 'Асинхронность', 'lessons' => [], 'tasks' => ['vue-js/promise-all', 'vue-js/latest-request'], 'topics' => ['vue-js', 'go'], 'do' => 'Объясните вслух, почему старый ответ может прийти позже нового.'],
                ['title' => 'Vue', 'lessons' => ['vue-js/02-vue'], 'tasks' => ['vue-js/courier-frontend'], 'topics' => ['vue-js', 'laravel'], 'do' => 'Проект: список заказов со всеми четырьмя состояниями экрана.'],
                ['title' => 'HTTP и безопасность', 'lessons' => ['http/01-http-security'], 'tasks' => [], 'topics' => ['http', 'security'], 'do' => 'Проверьте свои проекты на IDOR, XSS и инъекции.'],
                ['title' => 'Docker и CI', 'lessons' => ['devops/01-docker-ci'], 'tasks' => [], 'topics' => ['devops', 'db'], 'do' => 'Проект: всё поднимается одной командой, тесты идут на каждый push.'],
                ['title' => 'Итог недели', 'lessons' => [], 'tasks' => [], 'topics' => ['vue-js', 'http', 'devops'], 'do' => 'Проект: карта курьера в реальном времени. Мок-собеседование по фронтенду на 30 минут.'],
            ],
        ],
        [
            'title' => 'System design и собеседования',
            'goal' => 'Спокойно проходите полное собеседование и умеете рассказать о своих проектах.',
            'project' => 'Резюме, рассказ о себе на две минуты, три проекта на GitHub.',
            'days' => [
                ['title' => 'Как отвечать на system design', 'lessons' => ['architecture/02-system-design'], 'tasks' => ['architecture/courier-high-load'], 'topics' => ['architecture', 'db'], 'do' => 'Расскажите вслух, как устроен сокращатель ссылок на миллион пользователей.'],
                ['title' => 'Сбои и деградация', 'lessons' => [], 'tasks' => ['architecture/courier-slow-api'], 'topics' => ['architecture', 'rabbitmq'], 'do' => 'Проект: добавьте таймауты и поведение при сбое каждой части.'],
                ['title' => 'Полная репетиция', 'lessons' => [], 'tasks' => ['architecture/mock-fullstack'], 'topics' => ['laravel', 'go'], 'do' => 'Запишите себя, послушайте и выпишите слова-паразиты и паузы.'],
                ['title' => 'Слабые места', 'lessons' => [], 'tasks' => [], 'topics' => ['python', 'go', 'db'], 'do' => 'Перечитайте уроки по трём темам с самой низкой оценкой. Перерешайте три трудных задания.'],
                ['title' => 'Проекты и резюме', 'lessons' => [], 'tasks' => [], 'topics' => ['php', 'laravel', 'vue-js'], 'do' => 'Подготовьте рассказ о каждом проекте: задача, трудность, решение, результат.'],
                ['title' => 'Вторая репетиция', 'lessons' => [], 'tasks' => [], 'topics' => ['architecture', 'security'], 'do' => 'Повторите полное мок-собеседование и сравните оценки с первым. Начинайте откликаться.'],
            ],
        ],
    ],
];
