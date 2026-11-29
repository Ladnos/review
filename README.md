# Подготовка к собеседованию: Laravel backend / fullstack

Личное приложение для подготовки к собесу: база вопросов с ответами по PHP, Laravel, ООП/SOLID,
паттернам, БД/SQL, HTTP/REST, безопасности, архитектуре, Vue/JS и DevOps.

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

## Как добавлять вопросы

Вопросы лежат в `database/data/questions/*.php`, по файлу на категорию (порядок категорий задаёт имя файла).
Ответ пишется в Markdown. После правок:

```bash
php artisan db:seed
```

Сидер можно запускать сколько угодно раз: вопросы обновляются, отметки «выучено» сохраняются
(ключ вопроса строится из его текста, поэтому если поменять формулировку, отметка у этого вопроса сбросится).

## Тесты

```bash
php artisan test
```
