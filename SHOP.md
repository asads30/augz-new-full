# Магазин `/shop`

Раздел сайта: книги и методички (печатные и PDF, на русском и узбекском), мерч. Оплата Click / Payme по QR-коду, данные доставки — в Telegram-боте, PDF — по личной ссылке с водяным знаком.

| Где | Что |
|---|---|
| `front/app/pages/shop/index.vue` | `/shop`, `/uz/shop`, `/en/shop` — каталог, окно товара (`/shop#slug`), корзина, «Перезвоните мне» |
| `front/app/pages/shop/pay/[token].vue` | Оплата: QR Click/Payme, кнопки для телефона, автопроверка каждые 4 с, «Оплачено → в Telegram», скачивание PDF |
| `front/app/pages/shop/offer.vue` | Публичная оферта (текст — в админке) |
| `front/i18n/shop.ts` | Тексты RU / UZ / EN |
| `front/app/plugins/analytics.client.ts` | GTM (`NUXT_PUBLIC_GTM_ID`), UTM на 30 дней, виртуальные просмотры — на всём сайте |
| `admin/app/pages/shop/*` | Заказы, заказ по звонку, товары, «Перезвонить», настройки и менеджеры |
| `back/app/Services/Shop/*` | Заказы, Click, Payme, PDF, QR, Telegram-бот |
| `back/routes/api.php` (конец файла) | `/api/shop/*` и `/api/admin/shop/*` |
| `back/resources/shop/catalog.json` | Стартовый каталог (цены — заглушки) |

## Запуск локально

```bash
docker compose -f docker-compose.dev.yml up -d            # PostgreSQL + Laravel (PHP 8.4) на :8000
cd front && npm install && npm run dev                     # :3000
cd admin && npm install && npm run dev                     # :4000
```

В `back/.env` для разработки: `SHOP_FAKE_PAY=true` — на странице оплаты появится кнопка «Тест: имитировать оплату».

Импорт стартового каталога (фото, обложки, PDF лежат в папке материалов):

```bash
docker compose -f docker-compose.dev.yml exec back php -d memory_limit=1G artisan shop:import storage/app/private/import
```

## Режим оформления: заявка или онлайн-оплата

`SHOP_PAYMENT_MODE` в `back/.env` (по умолчанию `request`):

- `request` — **заявка**. Клиент оставляет телефон, видит «Заявка №N принята», QR Click/Payme не показываются. Менеджеру приходит уведомление в Telegram-группу (если бот подключён), заявка видна в админке со статусом «Не оплачен». Менеджер звонит, принимает оплату и нажимает **«Оплата получена»**: PDF-ссылки выдаются автоматически, для печатных товаров адрес вносится вручную.
- `online` — оплата Click / Payme по QR на сайте (нужны ключи мерчантов, см. ниже). Кнопка «Оплата получена» в админке остаётся для оплат мимо Click/Payme.

Переключение — только строка в `.env`, пересборка фронта не нужна (режим приходит из `/api/shop/settings`). Если включён `config:cache`, выполнить `php artisan config:cache` заново.

## Подключение на сервере

1. `php artisan migrate` — таблицы `shop_*`, роль пользователей, пункт меню «Магазин».
2. Переменные `back/.env` — см. блок «Магазин» в `back/.env.example`.
3. **Click**: в кабинете указать Prepare URL `https://API/api/shop/pay/click/prepare` и Complete URL `https://API/api/shop/pay/click/complete`. `merchant_trans_id` = номер заказа.
4. **Payme**: endpoint `https://API/api/shop/pay/payme`, поле счёта `order_id` = номер заказа, сумма в тийинах.
5. **Telegram**: создать бота, добавить его администратором в группу менеджеров, заполнить `TELEGRAM_*`, затем `php artisan shop:bot-webhook`. Для разработки без webhook: `php artisan shop:bot-poll`.
6. **Cron** (алерт «Оплачен, данных нет»): `* * * * * php /path/artisan schedule:run`.
7. В админке → Магазин → Настройки: телефоны, адрес самовывоза, текст оферты; менеджерам указать Telegram ID.
8. PHP: нужны расширения `gd` (желательно с WebP; без него фото сохраняются в JPEG). PDF с водяным знаком делает FPDI на чистом PHP — внешние программы не нужны.

Фото товаров — `storage/app/public/shop` (нужен `php artisan storage:link`). PDF — `storage/app/private/shop-pdf`, наружу не отдаются; готовые файлы с водяным знаком кешируются в `storage/app/private/shop-pdf-cache`.

## Роли

`users.role`: `admin` — всё; `manager` — заказы и заявки магазина (товары, настройки, возвраты — только admin). Существующие пользователи получили роль `admin`.
