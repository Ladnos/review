<?php

return [
    'slug' => 'devops',
    'name' => 'Git, Docker, DevOps',
    'questions' => [
        [
            'level' => 'junior',
            'q' => 'Чем git merge отличается от git rebase?',
            'source' => 'https://git-scm.com/book/en/v2/Git-Branching-Rebasing',
            'lesson' => 'devops/01-docker-ci#Git',
            'a' => <<<'MD'
- **merge** — создаёт merge-коммит, объединяющий две ветки (если целевая ветка не ушла вперёд, git просто передвинет указатель — это *fast-forward*; отдельный коммит можно потребовать через `--no-ff`). История сохраняется как была, видны ветвления. Безопасно для общих веток.
- **rebase** — переносит коммиты ветки поверх другой, **переписывая** их (новые хеши). История линейная и чистая.

Правило: **не делать rebase опубликованных веток, с которыми работают другие**. Rebase удобен для обновления своей feature-ветки от `main` и чистки истории (`git rebase -i` для squash/fixup) перед PR. После rebase запушенной ветки нужен `git push --force-with-lease` (безопаснее, чем `--force`).

Также: `squash merge` в PR сливает всю ветку одним коммитом.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Какие команды git вы используете для исправления ошибок?',
            'source' => 'https://git-scm.com/book/en/v2/Git-Tools-Reset-Demystified',
            'lesson' => 'devops/01-docker-ci#Git',
            'a' => <<<'MD'
- `git commit --amend` — исправить последний коммит (сообщение или файлы).
- `git reset --soft HEAD~1` — отменить коммит, изменения остаются в индексе; `--mixed` — в рабочей директории; `--hard` — удалить изменения.
- `git revert <sha>` — создать коммит, отменяющий указанный. Безопасно для опубликованной истории.
- `git restore <file>` — откатить изменения файла; `git restore --staged` — убрать из индекса.
- `git stash` / `git stash pop` — отложить изменения.
- `git cherry-pick <sha>` — перенести коммит.
- `git reflog` — история перемещений HEAD, спасает «потерянные» коммиты после reset.
- `git bisect` — бинарный поиск коммита, который сломал код.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое Docker? Чем образ отличается от контейнера?',
            'source' => 'https://docs.docker.com/get-started/docker-overview/',
            'lesson' => 'devops/01-docker-ci#Образ и контейнер',
            'a' => <<<'MD'
Docker упаковывает приложение со всем окружением в изолированный **контейнер** (используются namespaces и cgroups ядра Linux, без отдельной ОС, как у виртуальной машины).

- **Образ (image)** — неизменяемый шаблон из слоёв, собирается по `Dockerfile`.
- **Контейнер** — запущенный экземпляр образа с записываемым слоем поверх.
- **Volume** — постоянные данные вне контейнера (БД).
- **docker compose** — описание нескольких сервисов (app, nginx, mysql, redis) в одном YAML.

Для Laravel: **Laravel Sail** — готовое Docker-окружение. Практики Dockerfile: multi-stage сборка (composer и npm в отдельных стадиях), порядок слоёв для кеша (сначала `composer.json`, потом код), не запускать от root, `.dockerignore`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как вы деплоите Laravel-приложение? Что такое zero-downtime деплой?',
            'source' => 'https://laravel.com/docs/13.x/deployment',
            'lesson' => 'devops/01-docker-ci#Выкладка без простоя',
            'a' => <<<'MD'
Типичные шаги:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize          # config, routes, views, events cache
php artisan queue:restart     # воркеры подхватят новый код
# перезагрузка PHP-FPM / сброс OPcache, octane:reload
```

**Zero-downtime:** каждый релиз в отдельную папку `releases/2024...`, общие `storage` и `.env` через симлинки, после сборки атомарно переключить симлинк `current`. Инструменты: Deployer, Envoyer, Laravel Forge, Laravel Cloud, или CI/CD (GitHub Actions) + Kubernetes с rolling update.

Миграции должны быть **обратно совместимыми** (expand/contract): старый код работает с новой схемой. Например, переименование колонки — в несколько релизов: добавить новую, писать в обе, перенести данные, переключить чтение, удалить старую.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Что такое CI/CD? Что бы вы включили в пайплайн?',
            'source' => 'https://docs.github.com/en/actions',
            'lesson' => 'devops/01-docker-ci#CI',
            'a' => <<<'MD'
**CI (Continuous Integration)** — каждый push автоматически собирается и проверяется. **CD (Continuous Delivery/Deployment)** — автоматическая доставка на стенды и прод.

Пайплайн для Laravel-проекта:
1. установка зависимостей с кешем;
2. **линтер/стиль** — Laravel Pint, ESLint;
3. **статический анализ** — PHPStan / Larastan;
4. **тесты** — Pest/PHPUnit с БД в сервис-контейнере, покрытие;
5. `composer audit`, `npm audit`;
6. сборка фронта и Docker-образа;
7. деплой на staging, smoke-тесты, деплой на прод (вручную или автоматически);
8. уведомления, возможность отката.

Инструменты: GitHub Actions, GitLab CI, Jenkins.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как настроить nginx для Laravel?',
            'source' => 'https://laravel.com/docs/13.x/deployment#nginx',
            'lesson' => 'devops/02-server-monitoring#nginx для Laravel',
            'a' => <<<'MD'
```nginx
server {
    listen 80;
    server_name example.com;
    root /var/www/app/public;     # только public!
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known) { deny all; }
}
```

Ключевое: document root — папка `public` (иначе доступен `.env`), `try_files` направляет всё на фронт-контроллер, статика отдаётся nginx напрямую. Плюс HTTPS (Let's Encrypt), gzip/brotli, кеш-заголовки для `/build`.
MD,
        ],
        [
            'level' => 'middle',
            'q' => 'Как мониторить и логировать Laravel-приложение?',
            'source' => 'https://laravel.com/docs/13.x/logging',
            'lesson' => 'devops/02-server-monitoring#Логи, метрики и оповещения',
            'a' => <<<'MD'
- **Логи:** каналы в `config/logging.php` (`stack`, `daily`, `stderr` для Docker, Slack для критичных), структурированный JSON-формат, контекст (`Log::withContext(['request_id' => ...])`). Агрегация в ELK, Loki, Graylog.
- **Ошибки:** Sentry, Flare, Bugsnag.
- **Метрики и APM:** Prometheus + Grafana, New Relic, Datadog; Laravel Pulse (медленные запросы, джобы, пользователи), Nightwatch.
- **Локально:** Telescope, Debugbar.
- **Очереди:** Horizon (длина очередей, failed jobs, throughput).
- **Healthcheck:** `/up` эндпоинт в Laravel 11+.
- **Алерты** по ошибкам, латентности, длине очередей, месту на диске.
MD,
        ],
        [
            'level' => 'junior',
            'q' => 'Какие команды Linux нужно знать бэкенд-разработчику?',
            'source' => 'https://man7.org/linux/man-pages/',
            'lesson' => 'devops/01-docker-ci#Linux на собеседовании',
            'a' => <<<'MD'
- Файлы: `ls -la`, `cd`, `cp`, `mv`, `rm -r`, `find . -name "*.log"`, `du -sh`, `df -h`.
- Просмотр: `cat`, `less`, `head`, `tail -f storage/logs/laravel.log`, `grep -rn "Error"`.
- Права: `chmod 755`, `chown -R www-data:www-data storage bootstrap/cache`.
- Процессы: `ps aux | grep php`, `top`/`htop`, `kill`, `systemctl status php8.3-fpm`, `journalctl -u nginx`.
- Сеть: `curl -I`, `ss -tlnp`, `ping`, `dig`, `ssh`, `scp`/`rsync`.
- Прочее: `crontab -e`, `tar -czf`, пайпы и перенаправления (`|`, `>`, `>>`, `2>&1`), `xargs`, `awk`, `sed`.
MD,
        ],
    ],
];
