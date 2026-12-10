# Скрипты для сервера dxu.uz

Лежат на сервере в `~/bin` (пользователь `kas`). Здесь — копии для истории и повторной установки:
`scp ops/*.sh kas@100.73.42.114:bin/`.

- `dxu-user.sh` — создать или обновить пользователя админки (роль `admin` или `manager`). Пароль вводится скрыто.
- `dxu-telegram.sh` — ключи Telegram-бота магазина в `~/dxu/.env`, перезапуск back, тестовое сообщение в группу, webhook.

Запуск с Mac: `ssh -t kas@100.73.42.114 '~/bin/dxu-telegram.sh'`.

## Выкладка и откат (запускаются на Mac, нужен Tailscale)

- `bash ops/dxu-deploy.sh --dry-run` — показать, какие файлы на сервере изменятся и удалятся. Ничего не меняет.
- `bash ops/dxu-deploy.sh` — то же, затем спрашивает и выкладывает ветку `deploy/dxu`:
  бэкап в `~/backups/pre-<дата>` (дамп базы, том storage, исходники, теги образов `dxu-*:pre-<дата>`, копия compose) →
  rsync back/front/admin (без `.env`, `vendor`, `node_modules`, `storage`) → копия `dxu-user.sh`/`dxu-telegram.sh` в `~/bin` →
  `docker compose build` + `up -d` (без `--remove-orphans`) → reload nginx → проверка адресов и логов.
- `bash ops/dxu-rollback.sh pre-<дата>` — откатить: миграции, которых не было в старом коде, затем образы и исходники
  из бэкапа, перезапуск и reload nginx. Базу из дампа не восстанавливает — это вручную и только при порче данных.

## Запуск реестра на бою

После выкладки реестр скрыт (`REGISTRY_PUBLIC` по умолчанию `false`): нет в меню, футере и sitemap, страницы `noindex`.
Админка работает: можно загрузить данные через «Импорт из Excel». Чтобы открыть реестр:
в `~/dxu/docker-compose.yml` у back добавить `REGISTRY_PUBLIC: "true"` (бэкап compose — заранее),
`docker compose up -d back`, `docker exec dxu-nginx-1 nginx -s reload`. Sitemap обновится в течение 10 минут.
