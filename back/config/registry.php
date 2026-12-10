<?php

return [
    // Telegram-чат администратора реестра: напоминания о сроках и заявки «ошибка в данных».
    // Бот — тот же, что у магазина (TELEGRAM_BOT_TOKEN). Пусто → группа менеджеров магазина.
    // false — реестр скрыт до запуска: нет в меню, футере, sitemap и llms.txt, страницы noindex (по прямой ссылке открываются)
    'public' => (bool) env('REGISTRY_PUBLIC', false),

    'telegram_chat_id' => env('REGISTRY_TG_CHAT_ID', ''),

    // За сколько дней напоминать об окончании членства и документов партнёров
    'remind_days' => [30, 7],

    // Публичный JSON-API для партнёрских площадок: выключен, пока администратор не включит.
    // Ключи — через запятую в REGISTRY_OPEN_API_KEYS.
    'open_api' => [
        'enabled' => (bool) env('REGISTRY_OPEN_API', false),
        'keys'    => array_filter(array_map('trim', explode(',', (string) env('REGISTRY_OPEN_API_KEYS', '')))),
    ],

    'site_url'  => env('SHOP_SITE_URL', env('FRONTEND_URL', 'http://localhost:3000')),
    'admin_url' => env('SHOP_ADMIN_URL', 'http://localhost:4000'),
];
