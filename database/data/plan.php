<?php

/**
 * План на 13 недель: 6 дней в неделю, около 5 часов в день. Главный язык — PHP: с него план начинается,
 * а в остальные недели на него отведён час каждый день.
 *
 * День: title, lessons (уроки), tasks (задания), topics (темы новых вопросов, если вопросы по урокам дня закончились), do (что ещё сделать руками),
 * php (час PHP: те же lessons, tasks и do; в неделях PHP и Laravel его нет).
 * Неделя: extra — что делать сверх пяти часов, чтобы подтянуть Python и Go.
 */
return [
    'schedule' => [
        ['minutes' => 30, 'title' => 'Повторение', 'text' => 'Вопросы, которым сегодня подошёл срок. Отвечайте вслух, без подглядывания.'],
        ['minutes' => 60, 'title' => 'Час PHP', 'text' => 'Главный язык каждый день. В неделях PHP и Laravel добавьте этот час к практике.'],
        ['minutes' => 60, 'title' => 'Теория', 'text' => 'Сначала прочитайте уроки дня: на них построены новые вопросы. Каждый пример наберите руками и измените.'],
        ['minutes' => 100, 'title' => 'Практика', 'text' => 'Задания дня и проект. Застряли на 20 минут — берите подсказку.'],
        ['minutes' => 35, 'title' => 'Проверка с AI-агентом', 'text' => 'Новые вопросы по прочитанным урокам и разбор решений.'],
        ['minutes' => 15, 'title' => 'Итог', 'text' => 'Запишите три мысли: что понял, где ошибся, что повторить.'],
    ],
    'weeks' => [
        [
            'title' => 'PHP: язык, типы, паттерны',
            'goal' => 'Объясняете устройство PHP и пишете код, который легко менять.',
            'project' => 'Мини-фреймворк: маршруты, контейнер, middleware.',
            'extra' => 'Python: установите, пройдите урок «Python: запуск, типы, строки» и напишите пять мелких скриптов.',
            'days' => [
                [
                    'title' => 'Современный PHP', 'topics' => ['php', 'algorithms'],
                    'lessons' => ['php/01-modern', 'algorithms/01-structures'], 'tasks' => ['bug-hunt/list-becomes-object', 'bug-hunt/promo-code-match', 'php/money', 'php/valid-brackets'],
                    'do' => 'Ответьте вслух на вопросы раздела PHP, отметьте неуверенные.',
                ],
                [
                    'title' => 'Генераторы и память', 'topics' => ['php'],
                    'lessons' => ['php/02-runtime', 'php/04-functions-memory'], 'tasks' => ['bug-hunt/last-item-twice', 'php/csv-generator', 'php/lazy-collection'],
                    'do' => 'Посчитайте, сколько воркеров FPM поместится в 4 ГБ памяти.',
                ],
                [
                    'title' => 'Типы, ошибки, анализ', 'topics' => ['oop', 'php'],
                    'lessons' => ['php/03-quality', 'oop/01-basics'], 'tasks' => ['bug-hunt/zero-stock', 'bug-hunt/lost-kopeck', 'php/order-state', 'php/data-get'],
                    'do' => 'Подключите PHPStan к своему старому проекту и разберите десять ошибок.',
                ],
                [
                    'title' => 'SOLID и паттерны', 'topics' => ['oop', 'patterns'],
                    'lessons' => ['oop/02-solid-dependencies', 'patterns/02-behaviour'], 'tasks' => ['bug-hunt/moving-deadline', 'php/discount-strategy', 'oop/storage-contract'],
                    'do' => 'Найдите в своём коде по одному примеру на каждый принцип.',
                ],
                [
                    'title' => 'Фреймворк изнутри', 'topics' => ['bug-hunt', 'php', 'patterns'],
                    'lessons' => ['bug-hunt/01-method', 'php/05-class-mechanics'], 'tasks' => ['bug-hunt/half-refactored-cache', 'php/pipeline', 'php/container'],
                    'do' => 'Проект: соедините контейнер и конвейер middleware.',
                ],
                [
                    'title' => 'Итог недели', 'topics' => ['oop', 'security', 'php'],
                    'lessons' => ['oop/03-object-design', 'security/01-attacks'], 'tasks' => ['php/router', 'php/review-legacy-login', 'oop/unbreakable-cart'],
                    'do' => 'Проект: подключите маршруты. Мок-собеседование по PHP и ООП на 30 минут.',
                ],
            ],
        ],
        [
            'title' => 'Laravel',
            'goal' => 'Проходите код-ревью и задачу уровня прошлого собеседования.',
            'project' => 'Запись на консультации: Laravel и Vue.',
            'extra' => 'Python: уроки «Коллекции» и «Функции», задания на них. Начните раньше — третья неделя Python пройдёт легче.',
            'days' => [
                [
                    'title' => 'Запрос, контейнер и N+1', 'topics' => ['laravel', 'bug-hunt'],
                    'lessons' => ['laravel/01-request', 'laravel/02-eloquent'], 'tasks' => ['bug-hunt/skipped-rows', 'laravel/n-plus-one-review'],
                    'do' => 'Найдите в исходниках Laravel, где вызываются register и boot.',
                ],
                [
                    'title' => 'Eloquent и ловушки', 'topics' => ['laravel', 'bug-hunt'],
                    'lessons' => ['laravel/06-everyday', 'bug-hunt/02-traps'], 'tasks' => ['bug-hunt/swallowed-rollback', 'laravel/courier-backend-audit'],
                    'do' => 'Запишите свой аудит на диктофон и уложитесь в 10 минут.',
                ],
                [
                    'title' => 'Очереди и тесты', 'topics' => ['laravel', 'testing', 'bug-hunt'],
                    'lessons' => ['laravel/03-queues-tests', 'testing/01-testing'], 'tasks' => ['bug-hunt/pool-exception', 'laravel/courier-backend-fix', 'laravel/review-queue-job'],
                    'do' => 'Проверьте решение тестами, в том числе со сломанным сервисом.',
                ],
                [
                    'title' => 'API и права', 'topics' => ['laravel', 'patterns', 'security'],
                    'lessons' => ['laravel/04-api', 'patterns/01-create-connect'], 'tasks' => ['bug-hunt/foreign-invoices', 'laravel/project-booking'],
                    'do' => 'Проект: слоты, запись, политики. Тест на чужую запись обязателен.',
                ],
                [
                    'title' => 'Скорость', 'topics' => ['laravel', 'php', 'oop'],
                    'lessons' => ['laravel/05-performance'], 'tasks' => ['bug-hunt/cached-failure', 'bug-hunt/worker-memory', 'laravel/slow-report'],
                    'do' => 'Проект: включите shouldBeStrict и уберите всё, что он найдёт.',
                ],
                [
                    'title' => 'Рубеж: Laravel', 'topics' => ['patterns', 'bug-hunt', 'laravel'],
                    'lessons' => ['patterns/03-in-practice'], 'tasks' => ['bug-hunt/case-wallet'],
                    'do' => 'Проект: защита от гонки за последнее место. Кейс «Кошелёк» проходите с агентом-интервьюером и таймером: сценарий bug_hunt.',
                ],
            ],
        ],
        [
            'title' => 'SQL: запросы любой сложности',
            'goal' => 'Пишете соединения, группировки и оконные функции без подсказок.',
            'project' => 'Свой файл с 15 решёнными запросами и объяснением каждого.',
            'extra' => 'Python: уроки «Итераторы» и «Классы», проект «учёт расходов».',
            'days' => [
                [
                    'title' => 'JOIN и NULL', 'topics' => ['db', 'laravel'],
                    'lessons' => ['db/01-select'], 'tasks' => ['bug-hunt/null-revenue', 'db/users-without-orders', 'db/above-manager'],
                    'do' => 'Разверните учебную базу. Проверьте каждый пример урока.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: письмо после фиксации транзакции и напоминание за час.'],
                ],
                [
                    'title' => 'Группировки', 'topics' => ['terms', 'db', 'php'],
                    'lessons' => ['terms/03-code'], 'tasks' => ['db/city-revenue', 'db/cancelled-share'],
                    'do' => 'Сломайте запросы: перенесите условие из ON в WHERE, посмотрите на разницу.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: отмена записи и тест на повторную отмену.'],
                ],
                [
                    'title' => 'Окна', 'topics' => ['db', 'oop', 'laravel'],
                    'lessons' => ['db/02-windows-cte'], 'tasks' => ['db/top-salaries', 'db/second-salary'],
                    'do' => 'Напишите один запрос с row_number, rank и dense_rank и объясните разницу.',
                    'php' => ['lessons' => ['architecture/01-code'], 'tasks' => ['patterns/composable-rules'], 'do' => 'Проект «Запись»: список слотов без N+1, проверьте число запросов тестом.'],
                ],
                [
                    'title' => 'Отчёты по времени', 'topics' => ['terms', 'db', 'patterns'],
                    'lessons' => ['terms/01-execution'], 'tasks' => ['db/monthly-revenue', 'db/moving-sum'],
                    'do' => 'Повторите запросы завтрашним утром по памяти.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: отчёт для специалиста одним SQL-запросом.'],
                ],
                [
                    'title' => 'Иерархии и первые записи', 'topics' => ['terms', 'db', 'laravel'],
                    'lessons' => ['terms/02-data-security'], 'tasks' => ['db/subordinates', 'db/first-order'],
                    'do' => 'Решите первый заказ двумя способами: DISTINCT ON и row_number.',
                    'php' => ['lessons' => [], 'tasks' => ['php/build-tree'], 'do' => 'Соберите дерево категорий в PHP и сравните с рекурсивным запросом.'],
                ],
                [
                    'title' => 'Продуктовая аналитика', 'topics' => ['db', 'php'],
                    'lessons' => [], 'tasks' => ['db/longest-streak', 'db/retention', 'db/funnel'],
                    'do' => 'Объясните вслух приём gaps and islands.',
                    'php' => ['lessons' => [], 'tasks' => ['bug-hunt/case-catalog-filters'], 'do' => 'Проект «Запись»: README, CI, PHPStan. Выложите на GitHub.'],
                ],
            ],
        ],
        [
            'title' => 'PostgreSQL, Redis и работа с AI-агентами',
            'goal' => 'Читаете EXPLAIN, защищаетесь от гонок, проверяете код от агента так же строго, как чужой.',
            'project' => 'Таблица на миллион строк: три медленных запроса, индексы, замеры до и после.',
            'extra' => 'Python: уроки «Ошибки и тесты» и «Конкурентность», задание «LRU-кеш».',
            'days' => [
                [
                    'title' => 'Индексы и EXPLAIN', 'topics' => ['db', 'ai-agents', 'terms'],
                    'lessons' => ['db/03-indexes'], 'tasks' => ['db/index-not-used'],
                    'do' => 'Создайте миллион строк через generate_series и начните проект.',
                    'php' => ['lessons' => ['ai-agents/01-how-agents-work', 'ai-agents/02-workflow'], 'tasks' => ['ai-agents/agents-md'], 'do' => 'Напишите AGENTS.md для проекта «Запись» и проверьте, что он помогает.'],
                ],
                [
                    'title' => 'Пагинация и дубли', 'topics' => ['db', 'laravel'],
                    'lessons' => [], 'tasks' => ['db/keyset-pagination', 'db/dedupe-emails'],
                    'do' => 'Измерьте OFFSET 900000 и keyset на своей таблице.',
                    'php' => ['lessons' => [], 'tasks' => ['ai-agents/feature-with-agent'], 'do' => 'Лист ожидания в «Записи»: требования и тесты. Код пока не пишите.'],
                ],
                [
                    'title' => 'Транзакции и блокировки', 'topics' => ['db', 'ai-agents'],
                    'lessons' => ['db/04-transactions'], 'tasks' => ['db/transfer-race'],
                    'do' => 'Откройте два окна psql и вызовите lost update и deadlock своими руками.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Лист ожидания: реализация вместе с агентом, журнал его ошибок, проверка diff.'],
                ],
                [
                    'title' => 'Проектирование схемы', 'topics' => ['db', 'ai-agents'],
                    'lessons' => ['db/05-design-scale'], 'tasks' => [],
                    'do' => 'Спроектируйте схему интернет-магазина и попросите Claude её раскритиковать.',
                    'php' => ['lessons' => ['ai-agents/03-rules-at-work'], 'tasks' => ['ai-agents/review-agent-pr'], 'do' => 'Разберите pull request от агента, как на настоящем ревью.'],
                ],
                [
                    'title' => 'Redis и кеш', 'topics' => ['db', 'architecture', 'ai-agents'],
                    'lessons' => ['db/06-redis'], 'tasks' => [],
                    'do' => 'Добавьте кеш в проект «Запись» и проверьте, что он работает без Redis.',
                    'php' => ['lessons' => ['architecture/06-performance'], 'tasks' => ['php/cached-repository'], 'do' => 'Добавьте кеш вокруг готового класса, не меняя его.'],
                ],
                [
                    'title' => 'Рубеж: базы данных', 'topics' => ['interview', 'db', 'ai-agents'],
                    'lessons' => ['interview/01-conversation'], 'tasks' => [],
                    'do' => 'Мок-собеседование с Claude по SQL: три запроса на время и 15 минут теории.',
                    'php' => ['lessons' => [], 'tasks' => ['ai-agents/agent-permissions'], 'do' => 'Спроектируйте права для агента. Подготовьте рассказ «Как я работаю с ИИ» на две минуты. С этой недели можно откликаться на вакансии PHP.'],
                ],
            ],
        ],
        [
            'title' => 'Python: основа языка. PHP: Symfony',
            'goal' => 'Свободно пишете функции на Python и собираете небольшое API на Symfony.',
            'project' => 'Консольный учёт расходов: добавить, показать по категориям, сохранить в JSON.',
            'extra' => 'Python: решите по две задачи в день на Codewars или LeetCode уровня easy.',
            'days' => [
                [
                    'title' => 'Запуск, типы, строки', 'topics' => ['python', 'symfony', 'terms'],
                    'lessons' => ['python/01-start'], 'tasks' => ['python/clock-angle'],
                    'do' => 'Поставьте Python и редактор, создайте venv, напишите 10 мелких скриптов по примерам урока.',
                    'php' => ['lessons' => ['symfony/01-basics'], 'tasks' => [], 'do' => 'Установите Symfony, создайте первый контроллер, посмотрите debug:router и debug:autowiring.'],
                ],
                [
                    'title' => 'Коллекции', 'topics' => ['python', 'laravel', 'algorithms'],
                    'lessons' => ['python/02-collections'], 'tasks' => ['bug-hunt/shared-buckets', 'python/first-unique'],
                    'do' => 'Решите «две суммы» по памяти. Сравните время поиска в list и set на миллионе элементов.',
                    'php' => ['lessons' => [], 'tasks' => ['symfony/exception-listener'], 'do' => 'Единый формат ошибок на событиях ядра.'],
                ],
                [
                    'title' => 'Алгоритмы на коллекциях', 'topics' => ['algorithms', 'symfony', 'python'],
                    'lessons' => ['algorithms/02-techniques'], 'tasks' => ['python/merge-intervals', 'python/top-urls'],
                    'do' => 'Начните проект: добавление расхода и вывод списка.',
                    'php' => ['lessons' => ['symfony/02-doctrine-messenger'], 'tasks' => ['architecture/project-one-api'], 'do' => 'Начните API задач на Symfony: сущности и миграции.'],
                ],
                [
                    'title' => 'Функции и замыкания', 'topics' => ['python', 'oop'],
                    'lessons' => ['python/03-functions'], 'tasks' => ['bug-hunt/late-binding'],
                    'do' => 'Напишите по памяти декоратор, который измеряет время.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'API на Symfony: DTO, проверка данных, создание и список.'],
                ],
                [
                    'title' => 'Декораторы на практике', 'topics' => ['python', 'symfony', 'ai-agents'],
                    'lessons' => [], 'tasks' => ['python/retry'],
                    'do' => 'Проект: группировка по категориям и сохранение в JSON.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'API на Symfony: вход по токену и Voter.'],
                ],
                [
                    'title' => 'Итог недели', 'topics' => ['python', 'php'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Доделайте проект. Расскажите вслух за 5 минут, как он устроен. Перерешайте самое трудное задание недели с чистого листа.',
                    'php' => ['lessons' => [], 'tasks' => ['symfony/review-order-service'], 'do' => 'Код-ревью сервиса на Symfony.'],
                ],
            ],
        ],
        [
            'title' => 'Python: классы, генераторы, тесты. PHP: Symfony',
            'goal' => 'Пишете код, который можно тестировать, и сами пишете тесты.',
            'project' => 'Перепишите учёт расходов на классы, добавьте тесты pytest и чтение CSV генератором.',
            'extra' => 'Python: добавьте в проект экспорт в CSV, аргументы командной строки и проверку типов mypy.',
            'days' => [
                [
                    'title' => 'Итераторы и генераторы', 'topics' => ['python', 'symfony', 'terms'],
                    'lessons' => ['python/04-iterators'], 'tasks' => ['python/flatten', 'python/sync-batches'],
                    'do' => 'Прочитайте большой CSV построчно и сравните память с чтением целиком.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'API на Symfony: фоновая запись в журнал через Messenger.'],
                ],
                [
                    'title' => 'Классы и dataclass', 'topics' => ['python', 'oop'],
                    'lessons' => ['python/05-classes'], 'tasks' => [],
                    'do' => 'Перепишите проект на классы: модель расхода, хранилище, отчёт.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'API на Symfony: тесты WebTestCase, в том числе на чужую задачу.'],
                ],
                [
                    'title' => 'Структуры данных своими руками', 'topics' => ['python', 'symfony', 'algorithms'],
                    'lessons' => [], 'tasks' => ['python/lru-cache'],
                    'do' => 'Решите LRU двумя способами: через OrderedDict и через двусвязный список.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'API на Symfony: список без N+1, проверьте число запросов.'],
                ],
                [
                    'title' => 'Исключения, логи, pytest', 'topics' => ['python', 'laravel', 'testing'],
                    'lessons' => ['python/06-errors-tests'], 'tasks' => [],
                    'do' => 'Покройте проект тестами: обычный случай, пустые данные, битый файл.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Сравните свой код на Laravel и Symfony: пять отличий вслух.'],
                ],
                [
                    'title' => 'Ограничение частоты', 'topics' => ['architecture', 'python'],
                    'lessons' => ['architecture/03-resilience'], 'tasks' => ['python/rate-limiter'],
                    'do' => 'Объясните вслух разницу fixed window, sliding window и token bucket.',
                    'php' => ['lessons' => [], 'tasks' => ['php/sliding-window'], 'do' => 'Напишите скользящее окно на PHP и сравните с Python.'],
                ],
                [
                    'title' => 'Итог недели', 'topics' => ['http', 'python', 'symfony'],
                    'lessons' => ['http/01-http-security'], 'tasks' => ['python/review-report'],
                    'do' => 'Доделайте проект и выложите на GitHub с README.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Мок-собеседование по Symfony и Doctrine на 30 минут.'],
                ],
            ],
        ],
        [
            'title' => 'Python: Django, Flask, FastAPI. PHP: Yii2',
            'goal' => 'Объясняете GIL, выбираете фреймворк под задачу, пишете API с правами и тестами.',
            'project' => 'API задач на Django REST Framework, затем маленькая версия на FastAPI или Flask.',
            'extra' => 'Python: сделайте API задач на втором фреймворке целиком и добавьте Celery с повтором.',
            'days' => [
                [
                    'title' => 'Потоки, процессы, asyncio', 'topics' => ['python', 'yii', 'terms'],
                    'lessons' => ['python/07-concurrency'], 'tasks' => ['python/async-limit'],
                    'do' => 'Измерьте одну работу в потоках и процессах. Проверьте список сайтов с ограничением и таймаутом.',
                    'php' => ['lessons' => ['yii/01-basics'], 'tasks' => [], 'do' => 'Установите Yii2, сделайте модель и REST-контроллер.'],
                ],
                [
                    'title' => 'Django', 'topics' => ['python-web', 'yii', 'architecture'],
                    'lessons' => ['python-web/01-django'], 'tasks' => [],
                    'do' => 'Проект: модели, миграции, админка. Найдите N+1 и уберите его.',
                    'php' => ['lessons' => [], 'tasks' => ['yii/review-controller'], 'do' => 'Код-ревью контроллера на Yii2.'],
                ],
                [
                    'title' => 'Django REST Framework', 'topics' => ['python-web', 'laravel', 'http'],
                    'lessons' => ['python-web/02-drf'], 'tasks' => ['python-web/review-drf'],
                    'do' => 'Проект: сериализаторы, ViewSet, тест на чужую задачу.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'API задач на Yii2: rules, токен, checkAccess.'],
                ],
                [
                    'title' => 'FastAPI', 'topics' => ['python', 'python-web', 'security'],
                    'lessons' => ['python/08-web-db'], 'tasks' => [],
                    'do' => 'Три метода API, зависимости, документация на /docs, тесты через TestClient.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'API задач на Yii2: список только своих задач, поиск, постраничный вывод.'],
                ],
                [
                    'title' => 'Flask и сравнение', 'topics' => ['python-web', 'architecture', 'yii'],
                    'lessons' => ['python-web/03-flask'], 'tasks' => [],
                    'do' => 'Перенесите один метод API на Flask. Заполните таблицу сравнения фреймворков.',
                    'php' => ['lessons' => ['architecture/05-structure'], 'tasks' => [], 'do' => 'Вынесите логику из контроллера Yii2 в отдельный класс без Yii::$app.'],
                ],
                [
                    'title' => 'Рубеж: Python', 'topics' => ['python', 'python-web'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Мок-собеседование с Claude по Python и вебу, 45 минут. Выпишите три слабых места.',
                    'php' => ['lessons' => [], 'tasks' => ['bug-hunt/case-product-import'], 'do' => 'Расскажите вслух: Laravel, Symfony или Yii2, что и когда вы возьмёте.'],
                ],
            ],
        ],
        [
            'title' => 'Go: основа языка',
            'goal' => 'Пишете простые программы, понимаете срезы, указатели и интерфейсы.',
            'project' => 'Консольный список дел на Go с хранением в JSON и тестами.',
            'extra' => 'Go: пройдите A Tour of Go целиком и решите десять задач с Exercism.',
            'days' => [
                [
                    'title' => 'Первая программа, типы, ошибки', 'topics' => ['go', 'laravel', 'terms'],
                    'lessons' => ['go/01-start'], 'tasks' => ['go/monotonic-power'],
                    'do' => 'Пройдите первые два раздела A Tour of Go.',
                    'php' => ['lessons' => [], 'tasks' => ['php/query-builder'], 'do' => 'Безопасный построитель запросов.'],
                ],
                [
                    'title' => 'Срезы, map, строки', 'topics' => ['go', 'yii', 'algorithms'],
                    'lessons' => ['go/02-slices-maps'], 'tasks' => ['bug-hunt/append-overwrites', 'go/reverse-words'],
                    'do' => 'Нарисуйте на бумаге, что происходит с массивом при append.',
                    'php' => ['lessons' => [], 'tasks' => ['patterns/undo-redo'], 'do' => 'Прочитайте в исходниках Laravel класс Pipeline и расскажите, как он работает.'],
                ],
                [
                    'title' => 'Алгоритмы на срезах', 'topics' => ['terms', 'go', 'symfony'],
                    'lessons' => ['terms/04-production'], 'tasks' => ['go/cinema-seats', 'go/compress-ranges'],
                    'do' => 'Решите те же задачи на Python и сравните код.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Решите cinema-seats и compress-ranges на PHP.'],
                ],
                [
                    'title' => 'Структуры и интерфейсы', 'topics' => ['go', 'oop', 'python-web'],
                    'lessons' => ['go/03-structs-interfaces'], 'tasks' => [],
                    'do' => 'Проект: структура задачи и интерфейс хранилища с двумя реализациями.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: замените один сложный if на Strategy или State.'],
                ],
                [
                    'title' => 'Ошибки и тесты', 'topics' => ['go', 'python', 'yii'],
                    'lessons' => ['go/04-errors-tests'], 'tasks' => ['bug-hunt/nil-is-not-nil'],
                    'do' => 'Проект: табличные тесты и обёрнутые ошибки.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: запустите мутационные тесты Infection и усильте слабые места.'],
                ],
                [
                    'title' => 'Итог недели', 'topics' => ['http', 'go', 'laravel'],
                    'lessons' => ['http/02-protocols'], 'tasks' => [],
                    'do' => 'Доделайте проект. Расскажите вслух, чем интерфейсы Go отличаются от PHP.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Перерешайте с чистого листа контейнер или маршрутизатор.'],
                ],
            ],
        ],
        [
            'title' => 'Go: конкурентность',
            'goal' => 'Пишете код с горутинами без гонок и утечек и доказываете это тестами.',
            'project' => 'Параллельный загрузчик: список адресов, ограничение, таймаут, отчёт.',
            'extra' => 'Go: напишите второй раз по памяти worker pool, errgroup и семафор, прогоните с -race.',
            'days' => [
                [
                    'title' => 'Горутины и каналы', 'topics' => ['go', 'bug-hunt', 'laravel'],
                    'lessons' => ['go/05-goroutines'], 'tasks' => ['go/merge-channels'],
                    'do' => 'Запустите примеры урока и сломайте их: уберите close, буфер, Wait.',
                    'php' => ['lessons' => [], 'tasks' => ['bug-hunt/case-seat-booking'], 'do' => 'После кейса закройте такую же гонку в проекте «Запись» и напишите тест.'],
                ],
                [
                    'title' => 'Мьютексы и context', 'topics' => ['go', 'db', 'terms'],
                    'lessons' => ['go/06-sync-context'], 'tasks' => ['go/slow-call'],
                    'do' => 'Напишите счётчик с гонкой и найдите её через -race.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: Cache::lock и тест на одновременную запись.'],
                ],
                [
                    'title' => 'Поиск ошибок', 'topics' => ['go', 'symfony', 'patterns'],
                    'lessons' => [], 'tasks' => ['go/find-race', 'go/ttl-cache'],
                    'do' => 'Объясните вслух, как закончится каждая горутина в вашем коде.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Устная тренировка по Laravel: 10 вопросов.'],
                ],
                [
                    'title' => 'Worker pool', 'topics' => ['go', 'architecture'],
                    'lessons' => [], 'tasks' => ['go/worker-pool'],
                    'do' => 'Перепишите пул по памяти второй раз.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: Horizon, отдельные очереди, таймауты и повторы.'],
                ],
                [
                    'title' => 'Сеть с ограничением', 'topics' => ['go', 'http', 'algorithms'],
                    'lessons' => [], 'tasks' => ['go/url-checker'],
                    'do' => 'Доведите решение до проекта недели: флаги командной строки и отчёт.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: приём вебхука с проверкой подписи и защитой от повтора.'],
                ],
                [
                    'title' => 'Итог недели', 'topics' => ['architecture', 'go', 'php'],
                    'lessons' => ['architecture/07-cases'], 'tasks' => ['go/token-bucket'],
                    'do' => 'Сравните свой token bucket с решением на Python.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Мок-собеседование по PHP и Laravel на 30 минут, без подсказок.'],
                ],
            ],
        ],
        [
            'title' => 'Go: Gin, Echo и сервисы',
            'goal' => 'Собираете HTTP-сервис с базой, корректной остановкой и тестами.',
            'project' => 'Сокращатель ссылок на Go.',
            'extra' => 'Go: сделайте API задач на Gin или Echo с sqlc и сравните с версией на Laravel.',
            'days' => [
                [
                    'title' => 'HTTP и база', 'topics' => ['go', 'architecture'],
                    'lessons' => ['go/07-http-db'], 'tasks' => ['go/http-api'],
                    'do' => 'Добавьте в свой сервис логирование запросов и таймауты.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: Policy, 404 вместо 403 для чужих записей, тесты.'],
                ],
                [
                    'title' => 'Gin, Echo, chi, Fiber', 'topics' => ['go-web', 'laravel', 'terms'],
                    'lessons' => ['go-web/01-routers'], 'tasks' => ['go-web/review-gin'],
                    'do' => 'Один и тот же обработчик напишите на chi, Gin и Echo.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Сравните middleware в Laravel, Symfony и Gin: кто и как останавливает цепочку.'],
                ],
                [
                    'title' => 'Работа с базой: sqlc и GORM', 'topics' => ['go-web', 'db', 'architecture'],
                    'lessons' => ['go-web/02-database'], 'tasks' => [],
                    'do' => 'Напишите один запрос через pgx, sqlc и GORM. Повторите ловушку с false.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: EXPLAIN для трёх самых частых запросов, индексы.'],
                ],
                [
                    'title' => 'Под капотом, старт проекта', 'topics' => ['go', 'security', 'patterns'],
                    'lessons' => ['go/08-runtime'], 'tasks' => ['go/load-balancer', 'architecture/project-link-shortener'],
                    'do' => 'Снимите профиль через pprof. Проект: таблица, создание ссылки, переход.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проверьте «Запись» на IDOR, mass assignment и открытый редирект.'],
                ],
                [
                    'title' => 'Проект: тесты и запуск в Docker', 'topics' => ['go-web', 'devops', 'algorithms'],
                    'lessons' => ['go-web/03-service', 'devops/01-docker-ci'], 'tasks' => ['go/review-handler'],
                    'do' => 'Проект: тесты обработчиков, статистика переходов, Docker Compose, README.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: Docker Compose для Laravel, очереди и базы.'],
                ],
                [
                    'title' => 'Рубеж: Go', 'topics' => ['go', 'go-web'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Мок-собеседование с Claude по Go, 45 минут. Выпишите три слабых места.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Устная тренировка по паттернам и SOLID с примерами из своего кода.'],
                ],
            ],
        ],
        [
            'title' => 'RabbitMQ и WebSocket',
            'goal' => 'Проектируете обмен событиями без потерь и рассылку в реальном времени.',
            'project' => 'Итоговый сервис доставки: Laravel отправляет события, Go их принимает.',
            'extra' => 'Python: напишите второго потребителя тех же событий на Python с подтверждением вручную.',
            'days' => [
                [
                    'title' => 'RabbitMQ: основа', 'topics' => ['rabbitmq', 'php', 'architecture'],
                    'lessons' => ['rabbitmq/01-basics'], 'tasks' => [],
                    'do' => 'Поднимите RabbitMQ в Docker, пройдите первые пять официальных уроков на Python или Go.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Итоговый проект на Laravel: заказы, статусы, права.'],
                ],
                [
                    'title' => 'Надёжность', 'topics' => ['rabbitmq', 'db', 'terms'],
                    'lessons' => ['rabbitmq/02-reliability'], 'tasks' => ['rabbitmq/idempotent-consumer'],
                    'do' => 'Убейте потребителя посреди работы и посмотрите, что станет с сообщением.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Итоговый проект: таблица outbox в одной транзакции с заказом.'],
                ],
                [
                    'title' => 'Схема обмена', 'topics' => ['architecture', 'rabbitmq', 'laravel'],
                    'lessons' => ['architecture/04-distributed'], 'tasks' => ['rabbitmq/order-topology', 'architecture/project-courier'],
                    'do' => 'Проект: обмены, очереди, повторы, очередь ошибок.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Итоговый проект: команда, которая отправляет outbox в RabbitMQ.'],
                ],
                [
                    'title' => 'WebSocket', 'topics' => ['websockets', 'go-web', 'interview'],
                    'lessons' => ['websockets/01-websocket'], 'tasks' => ['websockets/hub'],
                    'do' => 'Проект: потребитель событий на Go.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Подключите Laravel Reverb к «Записи»: свободные места обновляются сами.'],
                ],
                [
                    'title' => 'Рассылка в реальном времени', 'topics' => ['websockets', 'security'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Проект: рассылка координат, переподключение клиента, проверка Origin.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Права на приватный канал Reverb и тест на чужого пользователя.'],
                ],
                [
                    'title' => 'Итог недели', 'topics' => ['rabbitmq', 'websockets', 'interview'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Проект: проверьте повторную доставку и падение каждой части по очереди.',
                    'php' => ['lessons' => [], 'tasks' => ['bug-hunt/case-support-chat'], 'do' => 'Тесты Laravel-части: повтор запроса, сбой брокера.'],
                ],
            ],
        ],
        [
            'title' => 'Фронтенд, HTTP, Docker',
            'goal' => 'Закрываете вторую половину fullstack: JavaScript, Vue, React, безопасность, выкладка.',
            'project' => 'Сервис доставки: интерфейс на Vue, Docker Compose, CI.',
            'extra' => 'Go: добавьте в сервис метрики Prometheus и корректную остановку. JavaScript: маленькая страница на React.',
            'days' => [
                [
                    'title' => 'JavaScript', 'topics' => ['vue-js', 'laravel', 'architecture'],
                    'lessons' => ['vue-js/01-javascript'], 'tasks' => ['bug-hunt/sort-spoils-list', 'bug-hunt/foreach-async', 'vue-js/event-emitter', 'vue-js/debounce'],
                    'do' => 'Предскажите вывод пяти примеров на event loop, потом запустите.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Устная тренировка по PHP: 10 вопросов без подготовки.'],
                ],
                [
                    'title' => 'Асинхронность', 'topics' => ['vue-js', 'http', 'interview'],
                    'lessons' => [], 'tasks' => ['vue-js/promise-all', 'vue-js/latest-request'],
                    'do' => 'Объясните вслух, почему старый ответ может прийти позже нового.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: ошибки API в одном формате, фронтенд показывает их у полей.'],
                ],
                [
                    'title' => 'Vue', 'topics' => ['vue-js', 'symfony', 'architecture'],
                    'lessons' => ['vue-js/02-vue'], 'tasks' => ['bug-hunt/spinner-stops-early', 'vue-js/courier-frontend'],
                    'do' => 'Проект: список заказов со всеми четырьмя состояниями экрана.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Сравните Inertia и отдельный SPA на своём проекте: что проще и почему.'],
                ],
                [
                    'title' => 'React и Node.js', 'topics' => ['react-node', 'vue-js', 'terms'],
                    'lessons' => ['react-node/01-react', 'react-node/02-node'], 'tasks' => ['react-node/review-react'],
                    'do' => 'Перепишите одну страницу проекта на React и сравните с Vue.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Повторите вопросы по Yii2 и Symfony, у которых низкая оценка.'],
                ],
                [
                    'title' => 'Сервер, безопасность, Docker', 'topics' => ['devops', 'http', 'vue-js'],
                    'lessons' => ['devops/02-server-monitoring'], 'tasks' => [],
                    'do' => 'Проект: всё поднимается одной командой, тесты идут на каждый push.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проверьте проекты на IDOR, XSS и инъекции, добавьте composer audit в CI.'],
                ],
                [
                    'title' => 'Итог недели', 'topics' => ['react-node', 'devops', 'vue-js'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Проект: карта курьера в реальном времени. Мок-собеседование по фронтенду на 30 минут.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Перерешайте с чистого листа задачу «Курьер» по бэкенду, уложитесь в час.'],
                ],
            ],
        ],
        [
            'title' => 'System design и собеседования',
            'goal' => 'Спокойно проходите полное собеседование и умеете рассказать о своих проектах.',
            'project' => 'Резюме, рассказ о себе на две минуты, три проекта на GitHub.',
            'extra' => 'Повторите самые слабые темы по Go и Python: их видно на странице «Прогресс».',
            'days' => [
                [
                    'title' => 'Как отвечать на system design', 'topics' => ['architecture', 'react-node'],
                    'lessons' => ['architecture/02-system-design'], 'tasks' => ['architecture/courier-high-load'],
                    'do' => 'Расскажите вслух, как устроен сокращатель ссылок на миллион пользователей.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Подготовьте ответ «Как организовать большое приложение на Laravel».'],
                ],
                [
                    'title' => 'Сбои и деградация', 'topics' => ['bug-hunt', 'architecture', 'rabbitmq'],
                    'lessons' => [], 'tasks' => ['architecture/courier-slow-api', 'architecture/pick-the-method'],
                    'do' => 'Проект: добавьте таймауты и поведение при сбое каждой части.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Проект «Запись»: что увидит пользователь, если упали Redis, почта и очередь?'],
                ],
                [
                    'title' => 'Полная репетиция', 'topics' => ['laravel', 'vue-js', 'interview'],
                    'lessons' => [], 'tasks' => ['architecture/mock-fullstack'],
                    'do' => 'Запишите себя, послушайте и выпишите слова-паразиты и паузы.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Разберите три самых слабых ответа по PHP и Laravel.'],
                ],
                [
                    'title' => 'Слабые места', 'topics' => ['python', 'go', 'db'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Перечитайте уроки по трём темам с самой низкой оценкой. Перерешайте три трудных задания.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Устная тренировка: Eloquent, очереди, контейнер, транзакции.'],
                ],
                [
                    'title' => 'Проекты и резюме', 'topics' => ['php', 'vue-js', 'devops'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Подготовьте рассказ о каждом проекте: задача, трудность, решение, результат.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Приведите в порядок README проекта «Запись»: по нему вас будут судить.'],
                ],
                [
                    'title' => 'Вторая репетиция', 'topics' => ['architecture', 'security', 'react-node'],
                    'lessons' => [], 'tasks' => [],
                    'do' => 'Повторите полное мок-собеседование и сравните оценки с первым.',
                    'php' => ['lessons' => [], 'tasks' => [], 'do' => 'Мок-собеседование по PHP и Laravel на 45 минут с Claude.'],
                ],
            ],
        ],
    ],
];
