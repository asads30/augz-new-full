<?php

use App\Models\Video;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('videos:sync-titles', function () {
    $videos = Video::all();
    $updated = 0;

    foreach ($videos as $video) {
        // Extract YouTube ID from embed URL or any YouTube URL
        if (preg_match('#(?:v=|/embed/|/shorts/|youtu\.be/)([a-zA-Z0-9_-]{11})#', $video->url, $m)) {
            $youtubeId = $m[1];
            $watchUrl  = "https://www.youtube.com/watch?v={$youtubeId}";

            try {
                $response = Http::timeout(5)->get('https://www.youtube.com/oembed', [
                    'url'    => $watchUrl,
                    'format' => 'json',
                ]);

                if ($response->ok() && $title = $response->json('title')) {
                    $video->update(['title' => $title]);
                    $this->line("  ✓ [{$video->id}] {$title}");
                    $updated++;
                } else {
                    $this->warn("  ✗ [{$video->id}] oEmbed вернул пустой ответ");
                }
            } catch (\Throwable $e) {
                $this->warn("  ✗ [{$video->id}] Ошибка: {$e->getMessage()}");
            }
        } else {
            $this->warn("  ? [{$video->id}] Не YouTube ссылка: {$video->url}");
        }
    }

    $this->info("Обновлено {$updated} из {$videos->count()} видео.");
})->purpose('Sync video titles from YouTube oEmbed API');

/*
|--------------------------------------------------------------------------
| Магазин /shop
|--------------------------------------------------------------------------
*/

use App\Models\Shop\Product;
use App\Services\Shop\FileService;
use App\Services\Shop\OrderService;
use App\Services\Shop\ShopBot;
use Illuminate\Support\Facades\Schedule;

// «Оплачен, данных нет» → группа менеджеров (cron: * * * * * php artisan schedule:run)
Schedule::call(fn () => OrderService::checkMissingData())->everyMinute()->name('shop-missing-data')->withoutOverlapping();

Artisan::command('shop:import {dir : папка с материалами} {--fresh : удалить товары без заказов перед импортом}', function (string $dir) {
    $catalog = json_decode(file_get_contents(resource_path('shop/catalog.json')), true);
    $dir = rtrim($dir, '/');
    $imageCache = [];
    // "polo.png#left" — левая половина картинки (фото «перед/спина» на одном кадре)
    $image = function (string $spec) use ($dir, &$imageCache) {
        if (isset($imageCache[$spec])) return $imageCache[$spec];
        [$file, $part] = array_pad(explode('#', $spec), 2, null);
        $path = "{$dir}/{$file}";
        if (! is_file($path)) throw new RuntimeException("Нет файла {$path}");
        if ($part) {
            $src = imagecreatefromstring(file_get_contents($path));
            $w = imagesx($src);
            $h = imagesy($src);
            $crop = imagecrop($src, ['x' => $part === 'left' ? 0 : intdiv($w, 2), 'y' => 0, 'width' => intdiv($w, 2), 'height' => $h]);
            $tmp = tempnam(sys_get_temp_dir(), 'img').'.png';
            imagepng($crop, $tmp);
            $path = $tmp;
        }
        return $imageCache[$spec] = FileService::saveImage($path);
    };

    if ($this->option('fresh')) {
        foreach (Product::all() as $p) {
            $used = \App\Models\Shop\OrderItem::whereIn('variant_id', $p->variants()->pluck('id'))->exists();
            $used ? $p->update(['is_visible' => false]) : $p->delete();
        }
    }

    foreach ($catalog['products'] as $i => $p) {
        $this->line("→ {$p['slug']}");
        $images = array_map($image, $p['images']);
        $product = Product::updateOrCreate(['slug' => $p['slug']], [
            'kind' => $p['kind'], 'title' => $p['title'], 'description' => $p['description'], 'translations' => $p['translations'],
            'images' => $images, 'in_stock' => true, 'is_visible' => true, 'sort_order' => $i + 1,
        ]);
        $product->variants()->delete();
        foreach ($p['variants'] as $j => $v) {
            $product->variants()->create([
                'format' => $v['format'], 'language' => $v['language'] ?? null, 'label' => $v['label'] ?? '',
                'label_translations' => $v['label_translations'] ?? [], 'price' => $v['price'], 'in_stock' => true, 'sort_order' => $j,
                'pdf_path' => isset($v['pdf']) ? FileService::savePdf("{$dir}/{$v['pdf']}") : null,
                'image' => isset($v['image']) ? $image($v['image']) : null,
            ]);
        }
    }
    $this->info('Готово: '.count($catalog['products']).' товаров. Цены — заглушки, проверьте в админке.');
})->purpose('Импорт стартового каталога магазина из папки материалов');

Artisan::command('shop:bot-poll', function () {
    $bot = app(ShopBot::class);
    if (! $bot->enabled()) {
        $this->error('TELEGRAM_BOT_TOKEN не задан');
        return 1;
    }
    $bot->api('deleteWebhook');
    $this->info('Бот запущен (long polling). Ctrl+C — остановить.');
    $offset = 0;
    while (true) {
        $updates = $bot->api('getUpdates', ['offset' => $offset, 'timeout' => 25]);
        foreach ($updates as $u) {
            $offset = $u['update_id'] + 1;
            try {
                $bot->handleUpdate($u);
            } catch (\Throwable $e) {
                $this->error($e->getMessage());
            }
        }
        OrderService::checkMissingData();
    }
})->purpose('Telegram-бот магазина в режиме long polling (для разработки)');

Artisan::command('shop:bot-webhook', function () {
    $url = rtrim(config('shop.api_url'), '/').'/api/shop/tg/webhook';
    $res = app(ShopBot::class)->api('setWebhook', ['url' => $url, 'secret_token' => config('shop.telegram.webhook_secret'), 'allowed_updates' => ['message', 'callback_query']]);
    $this->info("Webhook: {$url} → ".json_encode($res));
})->purpose('Подключить webhook Telegram-бота магазина');

Artisan::command('shop:tg-check', function () {
    $bot = app(ShopBot::class);
    if (! $bot->enabled()) {
        $this->error('TELEGRAM_BOT_TOKEN не задан.');
        return 1;
    }
    $me = $bot->api('getMe');
    if (! $me) {
        $this->error('Токен не принят Telegram — проверьте TELEGRAM_BOT_TOKEN.');
        return 1;
    }
    $this->info("Бот: @{$me['username']} (TELEGRAM_BOT_USERNAME должен быть {$me['username']})");

    // группы, где бот видел сообщения (работает, пока webhook не подключён)
    $updates = $bot->api('getUpdates', ['limit' => 100]);
    $chats = collect($updates)->map(fn ($u) => ($u['message'] ?? $u['my_chat_member'] ?? [])['chat'] ?? null)
        ->filter(fn ($c) => $c && in_array($c['type'], ['group', 'supergroup'], true))->unique('id');
    if ($chats->isEmpty()) {
        $this->warn('Групп не видно: добавьте бота в группу менеджеров и напишите там любое сообщение, затем повторите.');
    }
    foreach ($chats as $c) $this->line("  группа «{$c['title']}» → TELEGRAM_MANAGERS_CHAT_ID={$c['id']}");

    $group = config('shop.telegram.managers_chat_id');
    if ($group) {
        $ok = $bot->api('sendMessage', ['chat_id' => $group, 'text' => '✅ Магазин dxu.uz подключён: сюда будут приходить заказы и заявки «Перезвоните мне».']);
        $ok ? $this->info("Тестовое сообщение отправлено в {$group}") : $this->error("Не удалось написать в {$group}: бот добавлен в группу?");
    }
})->purpose('Проверка Telegram-бота магазина: токен, ID группы менеджеров, тестовое сообщение');

/*
|--------------------------------------------------------------------------
| Реестр членов ассоциации
|--------------------------------------------------------------------------
*/

use App\Services\Registry\Reminders;

// срок прошёл → «Истёк»; напоминания за 30 и 7 дней (нужен тот же cron schedule:run, что и магазину)
Schedule::call(fn () => Reminders::run())->dailyAt('09:00')->timezone('Asia/Tashkent')->name('registry-daily')->withoutOverlapping();

Artisan::command('registry:daily', function () {
    $r = Reminders::run();
    $this->info("Истекло: {$r['expired']}, напоминаний: {$r['reminders']}");
})->purpose('Реестр: автосмена статуса «Истёк» и напоминания о сроках (то же, что делает расписание в 09:00)');

/*
|--------------------------------------------------------------------------
| SEO
|--------------------------------------------------------------------------
*/

use App\Models\NewsArticle;
use App\Services\Seo\IndexNow;

Artisan::command('seo:indexnow {--all : главная, разделы и все опубликованные новости} {path?*}', function () {
    if (! IndexNow::enabled()) {
        $this->warn('IndexNow выключен (не боевой домен или INDEXNOW_ENABLED=false) — ничего не отправлено.');
        return;
    }
    $paths = $this->argument('path') ?: [];
    if ($this->option('all')) {
        $paths = array_merge($paths, ['/', '/about', '/services', '/membership', '/news', '/markets', '/regulations', '/contacts', '/shop', '/tenderzone'],
            NewsArticle::published()->pluck('id')->map(fn ($id) => "/news/{$id}")->all());
    }
    if (! $paths) {
        $this->error('Укажите пути (seo:indexnow /news/15) или --all');
        return;
    }
    $code = IndexNow::submit($paths);
    $n = count(IndexNow::urls($paths));
    in_array($code, [200, 202], true) ? $this->info("IndexNow принял {$n} адресов (HTTP {$code})") : $this->error("IndexNow: HTTP {$code}, см. laravel.log");
})->purpose('Сообщить Bing/Yandex (IndexNow) о страницах сайта — новости отправляются автоматически при публикации');

// Мероприятия: персональные данные записавшихся не храним дольше нужного — через 6 месяцев после события удаляем
Artisan::command('events:prune {--months=6}', function () {
    $months = (int) $this->option('months');
    $ids = \App\Models\Event::whereRaw("COALESCE(ends_at, starts_at) < ?", [now()->subMonths($months)])->pluck('id');
    $n = \App\Models\EventRegistration::whereIn('event_id', $ids)->delete();
    $this->info("Удалено записей: {$n}");
})->purpose('Удалить записи участников прошедших мероприятий старше N месяцев');
Schedule::command('events:prune')->monthlyOn(1, '03:00')->timezone('Asia/Tashkent')->name('events-prune')->withoutOverlapping();
