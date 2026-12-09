<?php

namespace App\Services\Shop;

use App\Models\Shop\DownloadLink;
use App\Models\Shop\Order;
use App\Models\Shop\OrderEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrderService
{
    /** Допустимые переходы статусов */
    private const FLOW = [
        'unpaid'             => ['cancelled'],
        'paid_awaiting_data' => ['new', 'shipped', 'ready_for_pickup', 'cancelled', 'completed'],
        'new'                => ['shipped', 'ready_for_pickup', 'cancelled', 'completed'],
        'shipped'            => ['completed', 'cancelled'],
        'ready_for_pickup'   => ['completed', 'cancelled'],
        'completed'          => ['cancelled'],
        'cancelled'          => [],
    ];

    /**
     * Создать заказ. Цена всегда считается на сервере.
     *
     * @param array<int, array{variant_id:int, qty:int}> $lines
     */
    public static function create(array $lines, string $phone, string $locale, array $extra = []): Order
    {
        // цены и акции считает Pricing — та же логика, что показывает корзина
        $quote = Pricing::quote($lines, $locale);
        $items = array_map(fn ($i) => array_diff_key($i, ['product_id' => 1]), $quote['items']);
        $total = $quote['total'];
        if ($total <= 0) throw new ShopException('bad_total');

        return DB::transaction(function () use ($items, $total, $phone, $locale, $extra) {
            $order = Order::create([
                'token'        => Str::random(24),
                'phone'        => $phone,
                'locale'       => $locale,
                'total'        => $total,
                'has_digital'  => collect($items)->contains('is_digital', true),
                'has_physical' => collect($items)->contains('is_digital', false),
                'expires_at'   => now()->addMinutes($extra['ttl_minutes'] ?? ShopSettings::get('qr_ttl_minutes')),
                'utm'          => $extra['utm'] ?? null,
                'referrer'     => $extra['referrer'] ?? null,
                'source'       => $extra['source'] ?? 'site',
                'comment'      => $extra['comment'] ?? null,
            ]);
            $order->items()->createMany($items);
            self::log($order->id, $extra['actor'] ?? 'client', 'created');
            return $order;
        });
    }

    /** «Обновить QR» */
    public static function refresh(Order $order): Order
    {
        if ($order->status === 'unpaid') {
            $order->update(['expires_at' => now()->addMinutes(ShopSettings::get('qr_ttl_minutes'))]);
        }
        return $order;
    }

    /**
     * Из серверных обработчиков Click/Payme, а в режиме заявок — менеджер вручную (provider = manual).
     * Идемпотентно: повтор ничего не меняет.
     */
    public static function markPaid(int $orderId, string $provider, ?string $actor = null): bool
    {
        $changed = Order::where('id', $orderId)->where('status', 'unpaid')
            ->update(['status' => 'paid_awaiting_data', 'provider' => $provider, 'paid_at' => now()]);
        if (! $changed) return false;

        self::log($orderId, $actor ?? $provider, 'paid', $actor ? ['provider' => $provider] : null);
        $order = Order::findOrFail($orderId);
        if ($order->has_digital) self::issueDownloads($order);
        if (! $order->has_physical) self::setStatus($order, 'completed', 'system');
        self::notify(fn (ShopBot $b) => $b->onPaid($order->fresh()));
        return true;
    }

    public static function issueDownloads(Order $order, string $actor = 'system'): void
    {
        // у клиента всегда одна актуальная ссылка на каждую книгу
        DownloadLink::where('order_id', $order->id)->where('revoked', false)->update(['revoked' => true]);
        foreach ($order->items()->where('is_digital', true)->get() as $item) {
            DownloadLink::create([
                'token'         => Str::random(48),
                'order_id'      => $order->id,
                'variant_id'    => $item->variant_id,
                'title'         => $item->title.($item->variant_label ? ' ('.$item->variant_label.')' : ''),
                'expires_at'    => now()->addDays(ShopSettings::get('download_ttl_days')),
                'max_downloads' => ShopSettings::get('download_limit'),
            ]);
        }
        self::log($order->id, $actor, 'downloads_issued');
    }

    public static function setStatus(Order $order, string $to, string $actor, array $extra = []): Order
    {
        $from = $order->status;
        if ($from !== $to && ! in_array($to, self::FLOW[$from] ?? [], true)) {
            throw new ShopException('bad_transition', 422);
        }
        $order->fill($extra);
        $order->status = $to;
        $order->save();
        self::log($order->id, $actor, 'status', ['from' => $from, 'to' => $to] + $extra);
        if ($from !== $to) self::notify(fn (ShopBot $b) => $b->onStatus($order->fresh()));
        return $order;
    }

    public static function log(int $orderId, string $actor, string $action, ?array $data = null): void
    {
        OrderEvent::create(['order_id' => $orderId, 'actor' => $actor, 'action' => $action, 'data' => $data]);
    }

    /** «Оплачен, данных нет» — вызывается планировщиком раз в минуту. */
    public static function checkMissingData(): int
    {
        // оплату, принятую менеджером вручную, не трогаем: адрес он вносит сам по телефону
        $list = Order::where('status', 'paid_awaiting_data')->where('has_physical', true)
            ->where(fn ($q) => $q->whereNull('provider')->orWhere('provider', '!=', 'manual'))
            ->whereNull('missing_data_alert_at')
            ->where('paid_at', '<', now()->subMinutes(ShopSettings::get('missing_data_alert_minutes')))
            ->get();
        foreach ($list as $o) {
            $o->update(['missing_data_alert_at' => now()]);
            self::notify(fn (ShopBot $b) => $b->onMissingData($o));
        }
        return $list->count();
    }

    /** Уведомления в Telegram не должны ломать оплату — ошибки только в лог. */
    public static function notify(callable $fn): void
    {
        try {
            $fn(app(ShopBot::class));
        } catch (\Throwable $e) {
            Log::error('[shop bot] '.$e->getMessage());
        }
    }
}
