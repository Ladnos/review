# Docker, CI и выкладка

## Образ и контейнер

**Образ** — неизменяемый набор слоёв, **контейнер** — запущенный процесс с изоляцией от остальных. Это не виртуальная машина: ядро общее с хостом.

```dockerfile
FROM golang:1.27 AS build
WORKDIR /src
COPY go.mod go.sum ./
RUN go mod download
COPY . .
RUN CGO_ENABLED=0 go build -o /app .

FROM gcr.io/distroless/static-debian12:nonroot
COPY --from=build /app /app
ENTRYPOINT ["/app"]
```

- **Порядок слоёв.** Зависимости копируют раньше кода: правка кода не заставит скачивать их заново.
- **Multi-stage.** Компилятор не попадает в итоговый образ.
- **Не root**, и секретов в образе нет: из слоя их можно достать даже после удаления.
- Нужен `.dockerignore`.

## Compose

Сервисы видят друг друга **по имени**: адрес базы — `db:5432`, а не `localhost`. `depends_on` ждёт только запуска; чтобы дождаться готовности, нужен `healthcheck` и `condition: service_healthy`. Данные живут в volume, контейнер можно удалить в любой момент.

## CI

На каждый pull request: установка зависимостей по lock-файлу, линтер и анализ типов, тесты, сборка. Быстрые проверки — первыми.

## Выкладка без простоя

1. Собрать новую версию рядом.
2. Применить миграции, **совместимые со старым кодом**.
3. Переключить трафик.
4. Перезапустить воркеры.
5. Следить за ошибками, иметь быстрый откат.

Для Laravel: `composer install --no-dev -o`, `php artisan migrate --force`, `php artisan optimize`, `php artisan queue:restart`.

## Git

- `merge` сохраняет историю веток, `rebase` переписывает коммиты заново. Общую ветку не перебазируют.
- `git revert` создаёт обратный коммит, безопасен для общей ветки. `git reset` двигает ветку назад.
- Потеряли коммит — `git reflog`.

## Linux на собеседовании

`ss -ltnp` — кто слушает порт, `top`, `free -h`, `df -h`, `journalctl -u nginx`, `grep -r`, `tail -f`. Права `644`: владелец читает и пишет, остальные читают. `SIGTERM` просит завершиться, `SIGKILL` убивает сразу.

## Проверь себя

1. Почему `COPY . .` первой строкой замедляет сборку?
2. Контейнер постоянно перезапускается. Ваши шаги?
3. Как удалить столбец без простоя?

## Источники

- [Обзор Docker](https://docs.docker.com/get-started/docker-overview/)
- [Сборка образов: советы](https://docs.docker.com/build/building/best-practices/)
- [Развёртывание Laravel](https://laravel.com/docs/13.x/deployment)
