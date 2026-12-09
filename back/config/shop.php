<?php

/**
 * Магазин /shop. Секреты — только в .env сервера, в базу и браузер не попадают.
 */
return [
    // адрес сайта (страница оплаты, возврат из Click/Payme)
    'site_url' => env('SHOP_SITE_URL', env('FRONTEND_URL', 'http://localhost:3000')),
    // публичный адрес API (ссылки на скачивание PDF, webhook бота)
    'api_url'  => env('SHOP_API_URL', env('APP_URL', 'http://localhost:8000')),
    // админка (ссылка «Открыть в админке» из Telegram)
    'admin_url' => env('SHOP_ADMIN_URL', 'http://localhost:4000'),

    // false — магазин скрыт: нет пункта «Магазин» в меню, у /shop стоит noindex, его нет в llms.txt.
    // Страница при этом открывается по прямой ссылке (для проверки перед запуском).
    'public' => (bool) env('SHOP_PUBLIC', true),

    // режим оформления:
    //   request — заявка: клиент оставляет телефон, менеджер звонит и принимает оплату,
    //             затем в админке отмечает «Оплата получена» (QR Click/Payme не показываются);
    //   online  — оплата Click / Payme по QR прямо на сайте (нужны ключи мерчантов ниже).
    'payment_mode' => env('SHOP_PAYMENT_MODE', 'request') === 'online' ? 'online' : 'request',

    // имитация оплаты — только при разработке; при APP_ENV=production всегда выключена
    'fake_pay' => env('SHOP_FAKE_PAY', false) && env('APP_ENV') !== 'production',

    'click' => [
        'service_id'       => env('CLICK_SERVICE_ID', ''),
        'merchant_id'      => env('CLICK_MERCHANT_ID', ''),
        'merchant_user_id' => env('CLICK_MERCHANT_USER_ID', ''),
        'secret_key'       => env('CLICK_SECRET_KEY', ''),
    ],

    'payme' => [
        'merchant_id' => env('PAYME_MERCHANT_ID', ''),
        'key'         => env('PAYME_KEY', ''),
        'test'        => env('PAYME_TEST_MODE', true),
    ],

    'telegram' => [
        'token'            => env('TELEGRAM_BOT_TOKEN', ''),
        'username'         => env('TELEGRAM_BOT_USERNAME', ''),
        'managers_chat_id' => env('TELEGRAM_MANAGERS_CHAT_ID', ''),
        'webhook_secret'   => env('TELEGRAM_WEBHOOK_SECRET', ''),
    ],

    'ga4' => [
        'measurement_id' => env('GA4_MEASUREMENT_ID', ''),
        'api_secret'     => env('GA4_API_SECRET', ''),
    ],
];
