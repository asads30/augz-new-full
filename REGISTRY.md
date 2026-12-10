# Реестр членов ассоциации

Разделы сайта: `/members/companies`, `/members/people`, `/partners`, `/verify`. Админка: «Реестр» в боковом меню.

## Где что

| Что | Файлы |
|---|---|
| Таблицы | `back/database/migrations/2026_12_10_1000*` (реестр, справочники, `navbar_links.parent_id`) |
| Модели | `back/app/Models/Registry/*` — `Member` (юр- и физлица), `Partner`, `PartnerDocument`, `Dictionary`, `ChangeRequest`, `History` |
| Публичные данные | `back/app/Services/Registry/Presenter.php` — белый список полей; всё, что уходит на сайт и в открытый API, проходит через него |
| Сохранение члена | `back/app/Services/Registry/MemberWriter.php` — общее для формы и импорта |
| Excel | `Importer.php` (шаблон, проверка, загрузка), `Exporter.php` (выгрузка реестра и отчётов) |
| Напоминания | `Reminders.php` + `routes/console.php` (`registry:daily`, 09:00 Ташкент) |
| API сайта | `app/Http/Controllers/Api/Registry/RegistryController.php` |
| Открытый API | `app/Http/Controllers/Api/Registry/OpenApiController.php` |
| Админский API | `app/Http/Controllers/Api/Admin/Registry/*` |
| Сайт | `front/app/pages/members/*`, `partners/*`, `verify/*`, `components/registry/*`, тексты `front/i18n/registry.ts` |
| Админка | `admin/app/pages/registry/*`, `components/registry/*` |

## Роли

- `admin` — всё, включая партнёров и правку справочников.
- `registry` (администратор реестра) — только раздел «Реестр»: юр- и физлица, импорт/выгрузка, заявки, отчёты; справочники — только просмотр. Создаётся `ops/dxu-user.sh`.
- `manager` — магазин, реестра не видит.

## Правила, заложенные по ТЗ

- Статусы: `active`, `expired` (автоматически по сроку), `suspended`, `excluded`, `draft`. Ручная смена — только с причиной; всё пишется в историю.
- Физлицо видно на сайте только с загруженным файлом согласия и только в полях из согласия (фото, место работы, контакты). ФИО, специализация и статус — всегда. ПИНФЛ и личный телефон зашифрованы, не публикуются и не выгружаются в Excel.
- Без согласия на индексацию — `noindex`, и физлица нет в sitemap и открытом API.
- Проверка членства: 30 запросов в минуту с IP.

## Импорт из Excel

Админка → «Импорт из Excel»: скачать шаблон → заполнить → «Проверить» (ничего не пишется, ошибки по строкам) → «Загрузить».

- Колонки ищутся по заголовку, порядок любой. Справочные значения — названием (на любом языке) или кодом, несколько — через `;`.
- Номер свидетельства можно перенести (DXU-2024-0153); пусто — выдаётся автоматически.
- Статус пусто → «Действующий», если срок не истёк, иначе «Истёк».
- Совпадение: юрлицо — ИНН или номер, физлицо — ПИНФЛ или номер. С галочкой «Обновлять существующие» карточка обновляется, пустые ячейки ничего не стирают.
- Выгрузка («Excel» в списке) — в тех же колонках, её можно поправить и загрузить обратно.

## Свидетельство

Карточка члена → «Свидетельство» → печатная страница A4 с QR на `/verify/{номер}`. PDF — через «Печать → Сохранить как PDF» в браузере. Серверный PDF не сделан: для FPDF нужен TTF-шрифт с кириллицей (например, DejaVu Sans или Manrope, лицензия OFL) — его нужно положить в проект.

## Открытый JSON-API

Выключен по умолчанию (404). Включить в `docker-compose.yml` у back:

```
REGISTRY_OPEN_API: "true"
REGISTRY_OPEN_API_KEYS: ${REGISTRY_OPEN_API_KEYS}   # ключи через запятую в ~/dxu/.env; пусто — без ключа
```

- `GET /api/registry/open/v1/members?type=company|person&status=active|all&updated_since=2026-12-01&per_page=100`
- `GET /api/registry/open/v1/members/{DXU-2026-0001}`
- `GET /api/registry/open/v1/check?inn=301000000` или `?number=DXU-2026-0001`

Заголовок `X-Api-Key`, если ключи заданы. Лимит 60 запросов в минуту на ключ (или IP).

## Сервер

- `REGISTRY_PUBLIC` — по умолчанию `false`: реестра нет в меню, футере, sitemap и llms.txt, страницы `noindex`, на главной счётчик членов берётся из настроек страницы, полоса партнёров — старая. По прямой ссылке всё открывается, админка работает. Запуск: в compose у back `REGISTRY_PUBLIC: "true"`, `docker compose up -d back`, reload nginx.
- `REGISTRY_TG_CHAT_ID` — чат для напоминаний и заявок «ошибка в данных»; пусто — группа менеджеров магазина.
- Напоминания за 30/7 дней и автосмена «Истёк» работают только с cron `schedule:run` (см. корневую памятку, ставится после «да» пользователя).
- Миграция сама добавляет пункт меню «Реестр» и ссылки в футер. Демо-записи (`RegistryDemoSeeder`) на production не создаются — реестр на бою пустой, пока не загружены данные.

## SEO

- Карточки: schema.org `Organization` / `Person` с `memberOf`; партнёры — `subjectOf` документы.
- Страницы отраслей и регионов: `/members/companies/industry/{код}`, `/members/companies/region/{код}`; пустые — `noindex`; в sitemap только непустые.
- `/verify/*` — `noindex`.
