<?php

namespace App\Services\Shop;

use App\Models\Page;
use Illuminate\Support\Facades\Cache;

/**
 * Настройки магазина, редактируемые в админке (хранятся в pages.slug = shop_settings).
 */
class ShopSettings
{
    public const DEFAULTS = [
        'phones'    => ['+998 55 503 12 21', ''],
        'telegram'  => 'augz_uz',
        'work_hours' => ['from' => 9, 'to' => 18, 'days' => [1, 2, 3, 4, 5]],
        'pickup_address' => [
            'ru' => 'г. Ташкент, Мирабадский район, ул. Нукуса, 89',
            'uz' => "Toshkent sh., Mirobod tumani, Nukus ko'chasi, 89",
            'en' => '89 Nukus St., Mirabad district, Tashkent',
        ],
        'pickup_lat' => 41.2986,
        'pickup_lng' => 69.2757,
        'delivery_text' => [
            'ru' => 'По Ташкенту — Яндекс Доставка, в регионы — CDEK Express или BTS, либо самовывоз из офиса. Доставка оплачивается отдельно по тарифу службы.',
            'uz' => "Toshkent bo'ylab — Yandex Dostavka, viloyatlarga — CDEK Express yoki BTS, yoki ofisdan olib ketish. Yetkazib berish xizmat tarifiga ko'ra alohida to'lanadi.",
            'en' => 'Tashkent — Yandex Delivery, regions — CDEK Express or BTS, or pick up at the office. Delivery is paid separately at the carrier’s rate.',
        ],
        'offer_text' => ['ru' => '', 'uz' => '', 'en' => ''],
        'download_ttl_days'          => 7,
        'download_limit'             => 5,
        'qr_ttl_minutes'             => 30,
        'missing_data_alert_minutes' => 30,
        'bot_texts'                  => [],
    ];

    public static function all(): array
    {
        return Cache::remember('shop_settings', 30, function () {
            $saved = Page::where('slug', 'shop_settings')->first()?->content ?? [];
            return array_replace(self::DEFAULTS, array_intersect_key($saved, self::DEFAULTS));
        });
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    public static function save(array $patch): array
    {
        $current = self::all();
        $next = array_replace($current, array_intersect_key($patch, self::DEFAULTS));
        $page = Page::firstOrCreate(['slug' => 'shop_settings'], ['content' => []]);
        $page->update(['content' => $next]);
        Cache::forget('shop_settings');
        return self::all();
    }

    /** Ташкент UTC+5 */
    public static function isWorkingTime(): bool
    {
        $h = self::get('work_hours');
        $now = now('Asia/Tashkent');
        return in_array((int) $now->dayOfWeekIso, $h['days'], true) && $now->hour >= $h['from'] && $now->hour < $h['to'];
    }
}
