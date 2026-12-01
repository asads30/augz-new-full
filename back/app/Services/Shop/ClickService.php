<?php

namespace App\Services\Shop;

use App\Models\Shop\ClickTransaction;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\PaymeTransaction;
use App\Models\Shop\PaymentLog;
use Illuminate\Support\Facades\Http;

/**
 * Click Shop API (Prepare / Complete) — https://docs.click.uz/click-api-request/
 * + Merchant API (фискализация, возврат) — https://docs.click.uz/merchant-api-request/
 * merchant_trans_id = shop_orders.id
 */
class ClickService
{
    private const ERR = [
        'ok'        => [0, 'Success'],
        'sign'      => [-1, 'SIGN CHECK FAILED!'],
        'amount'    => [-2, 'Incorrect parameter amount'],
        'action'    => [-3, 'Action not found'],
        'paid'      => [-4, 'Already paid'],
        'order'     => [-5, 'User does not exist'],
        'tx'        => [-6, 'Transaction does not exist'],
        'update'    => [-7, 'Failed to update user'],
        'request'   => [-8, 'Error in request from click'],
        'cancelled' => [-9, 'Transaction cancelled'],
    ];

    public static function handle(array $b, string $expectedAction): array
    {
        $reply = fn (string $e, array $extra = []) => [
            'click_trans_id'    => $b['click_trans_id'] ?? null,
            'merchant_trans_id' => $b['merchant_trans_id'] ?? null,
            'error'             => self::ERR[$e][0],
            'error_note'        => self::ERR[$e][1],
        ] + $extra;

        try {
            foreach (['click_trans_id', 'service_id', 'merchant_trans_id', 'amount', 'action', 'sign_time', 'sign_string'] as $k) {
                if (! isset($b[$k])) return $reply('request');
            }
            $secret = config('shop.click.secret_key');
            $base = $b['click_trans_id'].$b['service_id'].$secret.$b['merchant_trans_id']
                .($b['action'] === '1' ? ($b['merchant_prepare_id'] ?? '') : '')
                .$b['amount'].$b['action'].$b['sign_time'];
            if (! $secret || ! hash_equals(md5($base), (string) $b['sign_string'])) return $reply('sign');
            if ($b['action'] !== $expectedAction) return $reply('action');
            if ((string) $b['service_id'] !== (string) config('shop.click.service_id')) return $reply('request');

            $order = ctype_digit((string) $b['merchant_trans_id']) ? Order::find((int) $b['merchant_trans_id']) : null;
            if (! $order) return $reply('order');
            if (abs((float) $b['amount'] - $order->total) > 0.01) return $reply('amount');

            if ($expectedAction === '0') {
                if ($order->status !== 'unpaid') return $reply('paid');
                if ($order->expires_at->isPast()) return $reply('order');
                // идёт незавершённая оплата через Payme — не даём оплатить дважды
                if (PaymeTransaction::where('order_id', $order->id)->where('state', 1)->exists()) return $reply('paid');
                $tx = ClickTransaction::firstOrCreate(
                    ['click_trans_id' => (int) $b['click_trans_id']],
                    ['click_paydoc_id' => isset($b['click_paydoc_id']) ? (int) $b['click_paydoc_id'] : null, 'order_id' => $order->id, 'amount' => $order->total],
                );
                return $reply('ok', ['merchant_prepare_id' => $tx->id]);
            }

            // Complete
            $tx = ClickTransaction::where('click_trans_id', (int) $b['click_trans_id'])->first();
            if (! $tx || (string) $tx->id !== (string) ($b['merchant_prepare_id'] ?? '') || $tx->order_id !== $order->id) return $reply('tx');
            if ($tx->state === -1) return $reply('cancelled');
            if ($tx->state === 1) return $reply('ok', ['merchant_confirm_id' => $tx->id]); // повтор — без дублей

            if ((int) ($b['error'] ?? 0) < 0) {
                $tx->update(['state' => -1]);
                return $reply('cancelled');
            }
            if ($order->status !== 'unpaid') return $reply('paid');

            $tx->update(['state' => 1]);
            OrderService::markPaid($order->id, 'click');
            try {
                self::submitFiscal($order, $tx->click_paydoc_id);
            } catch (\Throwable $e) {
                report($e);
            }
            return $reply('ok', ['merchant_confirm_id' => $tx->id]);
        } catch (\Throwable $e) {
            report($e);
            return $reply('update');
        }
    }

    public static function log(string $kind, array $request, array $response): void
    {
        PaymentLog::create(['provider' => "click:{$kind}", 'request' => $request, 'response' => $response]);
    }

    /* ---------------- Merchant API ---------------- */

    private static function merchant(string $method, string $path, ?array $body = null): array
    {
        $ts = time();
        $auth = config('shop.click.merchant_user_id').':'.sha1($ts.config('shop.click.secret_key')).':'.$ts;
        $res = Http::withHeaders(['Auth' => $auth, 'Accept' => 'application/json'])
            ->send($method, 'https://api.click.uz/v2/merchant'.$path, $body ? ['json' => $body] : [])
            ->json() ?? [];
        PaymentLog::create(['provider' => 'click:merchant', 'request' => ['path' => $path, 'body' => $body], 'response' => $res]);
        return $res;
    }

    /** ИКПУ, код упаковки, НДС → чек ОФД. Формат сверить с актуальной документацией Click. */
    public static function submitFiscal(Order $order, ?int $paymentId): void
    {
        if (! config('shop.click.merchant_user_id') || ! $paymentId) return;
        $items = OrderItem::where('order_id', $order->id)->get();
        $res = self::merchant('POST', '/payment/ofd_data/submit_items', [
            'service_id'     => (int) config('shop.click.service_id'),
            'payment_id'     => $paymentId,
            'items'          => $items->map(fn ($i) => [
                'Name'        => mb_substr($i->title.($i->variant_label ? ' — '.$i->variant_label : ''), 0, 128),
                'SPIC'        => $i->ikpu,
                'PackageCode' => $i->package_code,
                'Price'       => $i->price * $i->qty * 100,
                'Amount'      => $i->qty,
                'VAT'         => (int) round($i->price * $i->qty * 100 * $i->vat_percent / (100 + $i->vat_percent)),
                'VATPercent'  => $i->vat_percent,
            ])->values()->all(),
            'received_ecash' => $order->total * 100,
            'received_cash'  => 0,
            'received_card'  => 0,
        ]);
        OrderService::log($order->id, 'click', 'fiscal_submitted', ['response' => $res]);
    }

    /** Возврат (reversal) через Merchant API. */
    public static function refund(Order $order): array
    {
        $tx = ClickTransaction::where('order_id', $order->id)->where('state', 1)->first();
        if (! $tx?->click_paydoc_id) return ['ok' => false, 'reason' => 'no_payment'];
        $res = self::merchant('DELETE', '/payment/reversal/'.config('shop.click.service_id').'/'.$tx->click_paydoc_id);
        $ok = (int) ($res['error_code'] ?? -1) === 0;
        if ($ok) $tx->update(['state' => -1]);
        return ['ok' => $ok, 'response' => $res];
    }
}
