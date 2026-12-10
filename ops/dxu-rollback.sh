#!/usr/bin/env bash
# Откат выкладки dxu.uz к образам и коду с меткой из dxu-deploy.sh. Запускается на Mac.
#   bash ops/dxu-rollback.sh pre-20261210-1530
#
# 1) Откатывает миграции, добавленные после метки (пока работает новый back — он их знает).
# 2) Возвращает образы back/front/admin и исходники ~/dxu/{back,front,admin} из бэкапа.
# 3) Перезапускает и делает reload nginx. База целиком из дампа НЕ восстанавливается — это вручную
#    (~/backups/<метка>/db.sql.gz), только если данные испорчены.
set -euo pipefail

HOST=${DXU_HOST:-kas@100.73.42.114}
TAG=${1:?Укажите метку, например pre-20261210-1530}
remote() { ssh -o ConnectTimeout=15 "$HOST" "$@"; }

remote "test -d ~/backups/$TAG && docker image inspect dxu-back:$TAG >/dev/null" || { echo "Нет бэкапа или образов с меткой $TAG"; exit 1; }
read -r -p "Откатить dxu.uz к $TAG? [y/N] " a; [[ "$a" =~ ^[yYдД] ]] || exit 0

remote "TAG='$TAG' bash -s" <<'REMOTE'
set -euo pipefail
cd ~/dxu
R=$(mktemp -d); trap 'rm -rf "$R"' EXIT
tar xzf ~/backups/$TAG/code.tgz -C "$R"
# миграции, которых не было в старом коде: откатываем только их (по --path; не выполненные Laravel пропустит)
extra=$(comm -13 <(ls "$R/back/database/migrations" | sort) <(ls back/database/migrations | sort))
if [ -n "$extra" ]; then
  echo "Откатываю миграции:"; echo "$extra" | sed 's/^/  /'
  paths=$(echo "$extra" | sed 's#^#--path=database/migrations/#' | tr '\n' ' ')
  docker exec dxu-back-1 php artisan migrate:rollback --force --step=50 $paths
fi
for s in back front admin; do docker tag "dxu-$s:$TAG" "dxu-$s:latest"; done
# исходники — как при выкладке: vendor, node_modules, storage, .env на сервере не трогаем
for d in back front admin; do
  rsync -a --delete --exclude=.env --exclude=vendor/ --exclude=node_modules/ --exclude=/storage/ --exclude='*.bak.*' \
        --exclude=.nuxt/ --exclude=.output/ --exclude=/public/storage "$R/$d/" "$d/"
done
docker compose up -d back front admin
sleep 3
docker exec dxu-nginx-1 nginx -s reload
docker ps --format '{{.Names}}  {{.Status}}' | grep dxu-
REMOTE

for u in https://dxu.uz/ https://api.dxu.uz/api/news https://admin.dxu.uz/login; do
  printf '   %s  %s\n' "$(curl -s -o /dev/null -m 30 -w '%{http_code}' "$u")" "$u"
done
echo "Откат к $TAG выполнен."
