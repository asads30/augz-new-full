<?php

$site = rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/');

return [
    'site_url' => $site,

    // IndexNow (Bing, Yandex, Seznam, Naver): мгновенно сообщаем поисковикам о новых и изменённых страницах.
    // Bing — источник веб-поиска ChatGPT, поэтому новости быстрее попадают и в ответы ИИ.
    // По умолчанию включено только на боевом домене — локально, на демо и стейджинге не шлём ничего.
    'indexnow' => filter_var(env('INDEXNOW_ENABLED', parse_url($site, PHP_URL_HOST) === 'dxu.uz'), FILTER_VALIDATE_BOOL),
    'indexnow_endpoint' => env('INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow'),
];
