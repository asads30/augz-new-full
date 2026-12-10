#!/usr/bin/env bash
# Подключить Telegram-бота магазина dxu.uz. Токен вводится скрыто, в чат и логи не попадает.
# Запуск на сервере: ~/bin/dxu-telegram.sh   (повторный запуск безопасен — значения перезапишутся)
set -euo pipefail
cd ~/dxu

# запрос к Bot API: токен передаётся curl через stdin, в списке процессов его не видно
tg() { printf 'url = "https://api.telegram.org/bot%s/%s"\n' "$TOKEN" "$1" | curl -s --max-time 20 -K -; }

read -rsp "Токен бота от @BotFather (ввод скрыт): " TOKEN; echo
TOKEN=$(echo -n "$TOKEN" | tr -d '[:space:]')
USERNAME=$(tg getMe | python3 -c 'import json,sys; d=json.load(sys.stdin); print(d["result"]["username"] if d.get("ok") else "")' 2>/dev/null || true)
[[ -n "$USERNAME" ]] || { echo "Telegram не принял токен. Проверьте, что скопировали его целиком."; exit 1; }
echo "Бот: @$USERNAME"

read -rp "ID группы менеджеров (начинается с -100…; Enter — найти автоматически): " CHAT
CHAT=$(echo -n "$CHAT" | tr -d '[:space:]')
if [[ -z "$CHAT" ]]; then
  tg deleteWebhook >/dev/null   # пока висит webhook, Telegram не отдаёт getUpdates
  echo "Группы, где бот видел сообщения:"
  tg getUpdates | python3 -c '
import json,sys
seen={}
for u in json.load(sys.stdin).get("result",[]):
    for k in ("message","my_chat_member","edited_message"):
        c=(u.get(k) or {}).get("chat")
        if c and c.get("type") in ("group","supergroup"): seen[c["id"]]=c.get("title","")
for i,t in seen.items(): print(f"  {i}  «{t}»")
if not seen: print("  (пусто) — добавьте бота в группу, напишите там любое сообщение и запустите скрипт снова")
'
  read -rp "Скопируйте ID нужной группы сюда: " CHAT
  CHAT=$(echo -n "$CHAT" | tr -d '[:space:]')
fi
[[ "$CHAT" =~ ^-?[0-9]+$ ]] || { echo "ID группы — это число, например -1001234567890"; exit 1; }

SECRET=$(grep -s '^TELEGRAM_WEBHOOK_SECRET=' .env | cut -d= -f2- || true)
[[ -n "$SECRET" ]] || SECRET=$(openssl rand -hex 32)

# записать в ~/dxu/.env (значения передаются через stdin, не через аргументы)
printf '%s\n%s\n%s\n%s' "$TOKEN" "$USERNAME" "$CHAT" "$SECRET" | python3 -c '
import sys,re
token,user,chat,secret=sys.stdin.read().split("\n")
vals={"TELEGRAM_BOT_TOKEN":token,"TELEGRAM_BOT_USERNAME":user,"TELEGRAM_MANAGERS_CHAT_ID":chat,"TELEGRAM_WEBHOOK_SECRET":secret}
lines=open(".env").read().splitlines()
lines=[l for l in lines if l.split("=",1)[0] not in vals]
lines+=[f"{k}={v}" for k,v in vals.items()]
open(".env","w").write("\n".join(lines)+"\n")
'
chmod 600 .env
echo "Ключи записаны в ~/dxu/.env. Перезапускаю back…"

docker compose up -d back >/dev/null 2>&1
sleep 8
docker exec dxu-nginx-1 nginx -s reload >/dev/null 2>&1
for i in $(seq 1 20); do docker exec dxu-back-1 php artisan --version >/dev/null 2>&1 && break; sleep 2; done

docker exec dxu-back-1 php artisan shop:tg-check || true
docker exec dxu-back-1 php artisan shop:bot-webhook | sed -E 's/"url":"[^"]*"//'
echo
echo "Готово. В группе должно появиться сообщение «✅ Магазин dxu.uz подключён»."
