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
        'telegram'  => 'uzbtender',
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

        // --- Акции (считаются только на сервере; на единицу товара — лучшая из подходящих скидок) ---
        // PDF той же книги, если в заказе есть её печатная версия
        'pdf_with_print_percent' => 50,
        // оптовые цены на одну позицию (одежда, кружки, печатные книги)
        'wholesale_tiers' => [['min' => 10, 'percent' => 10], ['min' => 30, 'percent' => 15]],
        // комплекты: товары по slug (format: print — только печатная книга); по 1 шт. каждого
        'bundles' => [
            [
                'id' => 'tenderchi-start', 'percent' => 10, 'active' => true,
                'title' => ['ru' => 'Набор тендерщика', 'uz' => "Tenderchi to'plami", 'en' => 'Tender Starter Kit'],
                'description' => ['ru' => 'Книга «Вход без приглашения. Тендеры» и фирменная кружка', 'uz' => "«Tenderchi: tizim siri» kitobi va brend krujka", 'en' => 'The book “Entry Without Invitation. Tenders” and a branded mug'],
                'items' => [['slug' => 'vhod-bez-priglasheniya-tendery', 'format' => 'print'], ['slug' => 'mug']],
            ],
            [
                'id' => 'customer-duo', 'percent' => 10, 'active' => true,
                'title' => ['ru' => 'Две книги о закупках', 'uz' => 'Xaridlar haqida ikki kitob', 'en' => 'Two Procurement Books'],
                'description' => ['ru' => 'Методическое пособие для заказчиков + «Вход без приглашения. Тендеры»', 'uz' => "Buyurtmachilar uchun qo'llanma + «Tenderchi: tizim siri»", 'en' => 'The customers’ guide + “Entry Without Invitation. Tenders”'],
                'items' => [['slug' => 'metodicheskoe-posobie-zakazchikov', 'format' => 'print'], ['slug' => 'vhod-bez-priglasheniya-tendery', 'format' => 'print']],
            ],
            [
                'id' => 'full-pack', 'percent' => 15, 'active' => true,
                'title' => ['ru' => 'Полный комплект АУГЗ', 'uz' => "DXIU to'liq to'plami", 'en' => 'Complete AUGZ Pack'],
                'description' => ['ru' => 'Обе книги, поло ANTICORRUPTION и кружка', 'uz' => 'Ikkala kitob, ANTICORRUPTION polosi va krujka', 'en' => 'Both books, the ANTICORRUPTION polo and a mug'],
                'items' => [['slug' => 'metodicheskoe-posobie-zakazchikov', 'format' => 'print'], ['slug' => 'vhod-bez-priglasheniya-tendery', 'format' => 'print'], ['slug' => 'polo-anticorruption'], ['slug' => 'mug']],
            ],
        ],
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
