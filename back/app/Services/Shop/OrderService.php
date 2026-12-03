<?php

namespace App\Services\Shop;

use App\Models\Shop\DownloadLink;
use App\Models\Shop\Order;
use App\Models\Shop\OrderEvent;
use App\Models\Shop\Variant;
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
        $lines = array_values(array_filter($lines, fn ($l) => ($l['qty'] ?? 0) > 0));
        if (! $lines) throw new ShopException('empty_cart');

        $variants = Variant::with('product')->whereIn('id', array_column($lines, 'variant_id'))->get()->keyBy('id');
        $items = [];
        foreach ($lines as $l) {
            $v = $variants[$l['variant_id']] ?? null;
            if (! $v || ! $v->product->is_visible) throw new ShopException('variant_not_found');
            if (! $v->available()) throw new ShopException('out_of_stock');
            $digital = $v->isDigital();
            $qty = $digital ? 1 : max(1, min(100, (int) $l['qty']));
            $items[] = [
                'variant_id'    => $v->id,
                'title'         => $v->product->titleIn($locale),
                'variant_label' => $v->labelIn($locale),
                'is_digital'    => $digital,
                'price'         => $v->price,
                'qty'           => $qty,
                'ikpu'          => $v->product->ikpu,
                'package_code'  => $v->product->package_code,
                'vat_percent'   => $v->product->vat_percent,
            ];
        }
        $total = array_sum(array_map(fn ($i) => $i['price'] * $i['qty'], $items));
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

    /** Только из серверных обработчиков Click/Payme. Идемпотентно: повтор ничего не меняет. */
    public static function markPaid(int $orderId, string $provider): bool
    {
        $changed = Order::where('id', $orderId)->where('status', 'unpaid')
            ->update(['status' => 'paid_awaiting_data', 'provider' => $provider, 'paid_at' => now()]);
        if (! $changed) return false;

        self::log($orderId, $provider, 'paid');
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
        $list = Order::where('status', 'paid_awaiting_data')->where('has_physical', true)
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
