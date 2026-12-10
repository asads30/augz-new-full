#!/usr/bin/env bash
# Выкладка ветки deploy/dxu на dxu.uz. Запускается на Mac (нужен Tailscale), не на сервере.
#
#   bash ops/dxu-deploy.sh --dry-run   — только показать, какие файлы изменятся и удалятся
#   bash ops/dxu-deploy.sh             — то же, потом спросить и выложить:
#                                        бэкап → заливка кода → сборка → запуск → проверка
#
# Порядок — как в памятке проекта (раздел 3). Файлы в корне ~/dxu (compose, .env, certs, mailtunnel) не трогаются.
# nginx — «сирота» вне compose: --remove-orphans не используется, после запуска — reload.
# Откат: bash ops/dxu-rollback.sh <метка>   (метку скрипт напечатает в конце)
set -euo pipefail

HOST=${DXU_HOST:-kas@100.73.42.114}
DEST=${DXU_DEST:-$HOST:dxu}          # DXU_DEST=/локальная/папка — проверка скрипта без сервера
BRANCH=deploy/dxu
DIRS=(back front admin)
TAG=pre-$(date +%Y%m%d-%H%M)
DRY=0; [[ "${1:-}" == "--dry-run" ]] && DRY=1

cd "$(dirname "$0")/.."
say() { printf '\n\033[1;33m== %s\033[0m\n' "$*"; }
ask() { local a; read -r -p "$1 [y/N] " a; [[ "$a" =~ ^[yYдД] ]]; }
remote() { ssh -o ConnectTimeout=15 "$HOST" "$@"; }

say "1. Код: $BRANCH"
git rev-parse --verify -q "$BRANCH" >/dev/null || { echo "Нет ветки $BRANCH"; exit 1; }
git log -1 --format='   %h %s (%cr)' "$BRANCH"
if [[ -n "$(git status --porcelain -- back front admin)" ]]; then
  echo "   Внимание: в рабочей папке есть незакоммиченные изменения — они НЕ уедут (выкладывается только $BRANCH)."
fi
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT
git archive "$BRANCH" "${DIRS[@]}" | tar -x -C "$TMP"

if [[ -z "${DXU_DEST:-}" ]]; then
  say "2. Связь с сервером"
  remote true || { echo "Нет связи с $HOST. Включён Tailscale? В офисной сети — раздать интернет с телефона."; exit 1; }
  echo "   ok"
fi

# то же, что исключали при прошлых выкладках, + симлинк public/storage
EXCL=(--exclude=.env --exclude=vendor/ --exclude=node_modules/ --exclude=/storage/ --exclude='*.bak.*'
      --exclude=.nuxt/ --exclude=.output/ --exclude=/public/storage)

say "3. Что изменится на сервере (сравнение по содержимому)"
DELS=0
for d in "${DIRS[@]}"; do
  out=$(rsync -ac --delete --dry-run -i "${EXCL[@]}" "$TMP/$d/" "$DEST/$d/")
  changed=$(grep -E '^[<>]f' <<<"$out" || true)
  deleted=$(grep '^\*deleting' <<<"$out" || true)
  echo "--- $d: изменится/добавится $(grep -c . <<<"$changed" || true), удалится $(grep -c . <<<"$deleted" || true)"
  [[ -n "$changed" ]] && sed -E 's/^[^ ]+ /     /' <<<"$changed"
  if [[ -n "$deleted" ]]; then
    DELS=1
    echo "   !! будут УДАЛЕНЫ:"
    sed -E 's/^\*deleting +/     - /' <<<"$deleted"
  fi
done

if (( DRY )); then
  echo; echo "Это был просмотр, на сервере ничего не менялось. Выложить: bash ops/dxu-deploy.sh"
  exit 0
fi
[[ -n "${DXU_DEST:-}" ]] && { echo "DXU_DEST задан — дальше только на настоящем сервере"; exit 0; }
(( DELS )) && echo && echo "Проверьте список удаляемых файлов выше: там не должно быть ничего, что есть только на сервере."
echo
ask "Сделать бэкап и выложить на dxu.uz (метка $TAG)?" || { echo "Отменено."; exit 0; }

say "4. Бэкап на сервере → ~/backups/$TAG"
remote "TAG='$TAG' bash -s" <<'REMOTE'
set -euo pipefail
B=~/backups/$TAG; mkdir -p "$B"; cd ~/dxu
cp -p docker-compose.yml "docker-compose.yml.bak.$TAG"
docker exec dxu-db-1 sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip > "$B/db.sql.gz"
[ "$(gunzip -c "$B/db.sql.gz" | head -c 1000 | wc -c)" -gt 100 ] || { echo "Дамп базы пустой — стоп"; exit 1; }
docker run --rm --entrypoint tar -v dxu_back_storage:/v:ro -v "$B":/b dxu-back czf /b/back_storage.tgz -C /v .
tar czf "$B/code.tgz" --exclude=node_modules --exclude=vendor --exclude=.output --exclude=.nuxt back front admin
for s in back front admin; do docker tag "dxu-$s:latest" "dxu-$s:$TAG"; done
ls -lh "$B"
echo "образы: $(docker images --format '{{.Repository}}:{{.Tag}}' | grep ":$TAG" | tr '\n' ' ')"
REMOTE

say "5. Заливка кода"
for d in "${DIRS[@]}"; do
  rsync -ac --delete "${EXCL[@]}" "$TMP/$d/" "$DEST/$d/"
  echo "   $d — ok"
done
# серверные скрипты (роль registry в dxu-user.sh и т.п.)
scp -q ops/dxu-user.sh ops/dxu-telegram.sh "$HOST:bin/" && remote 'chmod +x ~/bin/dxu-user.sh ~/bin/dxu-telegram.sh' && echo "   ~/bin — ok"

say "6. Сборка и запуск (несколько минут)"
remote 'bash -s' <<'REMOTE'
set -euo pipefail
cd ~/dxu
docker compose build back front admin
docker compose up -d back front admin
sleep 3
docker exec dxu-nginx-1 nginx -s reload
REMOTE

say "7. Проверка"
for i in $(seq 1 30); do
  [[ "$(curl -s -o /dev/null -m 10 -w '%{http_code}' https://api.dxu.uz/api/news)" == 200 ]] && break
  sleep 3
done
for u in https://dxu.uz/ https://dxu.uz/news https://api.dxu.uz/api/news https://admin.dxu.uz/login \
         https://api.dxu.uz/api/registry/meta https://dxu.uz/members/companies https://dxu.uz/verify https://dxu.uz/sitemap.xml; do
  printf '   %s  %s\n' "$(curl -s -o /dev/null -m 30 -w '%{http_code}' "$u")" "$u"
done
if curl -s -m 15 https://api.dxu.uz/api/navbar | grep -q '"/members"'; then
  echo "   !! «Реестр» есть в меню — значит REGISTRY_PUBLIC включён"
else
  echo "   реестр скрыт (нет в меню) — как и задумано до загрузки данных"
fi
remote 'docker ps --format "   {{.Names}}  {{.Status}}" | grep dxu-
echo "   миграции реестра:"; docker exec dxu-back-1 php artisan migrate:status 2>/dev/null | grep -i registry | sed "s/^/   /"
echo "   ошибки в логах за 10 минут:"; { docker logs --since 10m dxu-back-1 2>&1; docker logs --since 10m dxu-front-1 2>&1; } | grep -iE "error|exception|fatal" | tail -5 | sed "s/^/   /" || true'

echo
echo "Готово. Метка бэкапа: $TAG"
echo "Если что-то не так — откат: bash ops/dxu-rollback.sh $TAG"
