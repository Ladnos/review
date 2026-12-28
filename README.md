# Подготовка к собеседованию: Laravel backend / fullstack

Личный тренажёр для подготовки к собесу до уровня middle: Python, Go, SQL, PHP, Laravel, RabbitMQ, WebSocket,
Vue/JS, безопасность, архитектура и DevOps.

- план на 13 недель (6 дней по 5 часов), 36 уроков, 189 вопросов по теории и 63 практических задания;
- MCP-сервер: Claude сам задаёт вопросы, проверяет ответы, ставит оценку и назначает повторение;
- категории с прогрессом, поиск по вопросам и ответам, фильтр по уровню (junior / middle / senior);
- отметка «выучено» (хранится в БД) и фильтр «не выученные»;
- режим тренировки: случайный вопрос, ответ открывается по кнопке, «Знаю» / «Повторить позже».

Стек: Laravel 13, Vue 3 (Vite), Tailwind CSS 4, SQLite.

## Запуск

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build   # или npm run dev для разработки
php artisan serve              # http://127.0.0.1:8000
```

## Занятия с Claude (MCP)

Сервер работает на вашем компьютере, ничего размещать в интернете не нужно. Сначала выполните шаги из раздела «Запуск».

**Claude Code.** Откройте папку проекта и запустите `claude`: сервер `trainer` описан в `.mcp.json`, останется разрешить его.
Начните с команды `/mcp__trainer__training` или напишите «проведи занятие».

**Claude Desktop.** Settings → Developer → Edit Config, добавьте сервер с полным путём к проекту и перезапустите приложение:

```json
{
    "mcpServers": {
        "trainer": {
            "command": "php",
            "args": ["/полный/путь/к/review/artisan", "mcp:start", "trainer"]
        }
    }
}
```

Если приложение не находит `php`, укажите полный путь к нему (`which php`, на Windows `where php`).

Есть три готовых сценария: `training` (занятие по плану), `voice` (устная тренировка) и `mock_interview` (репетиция собеседования).
Заготовки задач на код Claude создаёт в `storage/app/practice`. Оценки и комментарии видны на сайте, в разделе «Прогресс».

С телефона доступны план, теория и задания на GitHub Pages. Кнопка «Скопировать для Claude» даёт текст, с которым
Claude проверит ответ в обычном чате, но оценка в тренажёр не попадёт.

## Онлайн-версия (GitHub Pages)

Сайт: https://ladnos.github.io/review/

При каждом пуше в `main` GitHub Actions (`.github/workflows/pages.yml`) прогоняет тесты, выгружает вопросы
в `questions.json` (`php artisan questions:export`) и публикует статическую сборку (`npm run build:static`).
В онлайн-версии нет сервера, поэтому отметки «выучено» хранятся в localStorage браузера.

Один раз нужно включить Pages: Settings → Pages → Source: **GitHub Actions**.

## Проверка материалов

`scripts/verify_bank.py` прогоняет эталонные решения всех задач через их тесты, убеждается, что заготовки тесты не проходят,
и выполняет примеры кода с пометкой `→` в ответах и уроках. Нужны PHP, Go, Node, Python с pytest и PostgreSQL:

```bash
PGHOST=localhost PGUSER=postgres PGPASSWORD=secret python3 scripts/verify_bank.py
```

## Как добавлять вопросы

Вопросы лежат в `database/data/questions/*.php`, по файлу на категорию (порядок категорий задаёт имя файла).
Ответ пишется в Markdown. После правок:

```bash
php artisan db:seed
```

Задания лежат в `database/data/tasks/<тема>/<задание>`, уроки — в `database/data/lessons`, план — в `database/data/plan.php`.

Для онлайн-версии достаточно закоммитить изменения в `main`: сайт пересоберётся сам.

Сидер можно запускать сколько угодно раз: вопросы обновляются, отметки «выучено» сохраняются
(ключ вопроса строится из его текста, поэтому если поменять формулировку, отметка у этого вопроса сбросится).

## Тесты

```bash
php artisan test
```
