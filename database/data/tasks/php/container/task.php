<?php

return [
    'title' => 'Мини-контейнер зависимостей с autowiring',
    'level' => 'middle',
    'minutes' => 45,
    'source' => 'https://www.php.net/manual/en/book.reflection.php',
    'lesson' => 'oop/02-solid-dependencies#DIP, DI, IoC и контейнер',
    'q' => <<<'MD'
Реализуйте контейнер:

```php
$container->bind(LoggerInterface::class, FileLogger::class); // новый объект каждый раз
$container->singleton(Clock::class, fn () => new Clock('UTC'));
$container->get(ReportService::class); // зависимости конструктора подставляются сами
```

- `bind` и `singleton` принимают имя класса или замыкание, которое получает контейнер.
- Незарегистрированный класс создаётся через рефлексию, рекурсивно.
- Параметр со скалярным типом и значением по умолчанию получает это значение; без него — `RuntimeException` с понятным текстом.
- Циклическая зависимость даёт `RuntimeException`, а не бесконечную рекурсию.
MD,
    'hints' => ['`(new ReflectionClass($id))->getConstructor()?->getParameters()`.', '`ReflectionNamedType::isBuiltin()` отличает `int` от класса.', 'Храните список классов, которые создаются прямо сейчас.'],
    'rubric' => [
        ['critical', 'Рекурсивно создаёт зависимости по типам'],
        ['critical', '`singleton` возвращает тот же объект, `bind` — каждый раз новый'],
        ['critical', 'Обнаруживает цикл'],
        ['middle', 'Понятные ошибки: интерфейс без привязки, скаляр без значения'],
        ['middle', 'Объясняет, чем DI отличается от service locator'],
        ['plus', 'Говорит, почему singleton опасен в Octane и воркерах очереди'],
    ],
    'a' => 'Список создаваемых классов нужно чистить в `finally`: иначе после одной ошибки контейнер будет считать класс «застрявшим». Service locator — это когда класс сам просит зависимости у контейнера; при DI он получает их в конструкторе и о контейнере не знает.',
];
