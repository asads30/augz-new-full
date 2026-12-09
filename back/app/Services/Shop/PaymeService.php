<?php

namespace App\Services\Shop;

use App\Models\Shop\ClickTransaction;
use App\Models\Shop\Order;
use App\Models\Shop\PaymeTransaction;
use App\Models\Shop\PaymentLog;

/**
 * Payme Merchant API (JSON-RPC) — https://developer.help.paycom.uz/metody-merchant-api/
 * account: { order_id: shop_orders.id }; суммы в тийинах (×100).
 */
class PaymeService
{
    private const TIMEOUT_MS = 43_200_000; // 12 часов — стандарт Payme

    private static function err(int $code, string $ru, string $uz, string $en, ?string $data = null): array
    {
        return array_filter(['code' => $code, 'message' => compact('ru', 'uz', 'en'), 'data' => $data], fn ($v) => $v !== null);
    }

    private static function errors(): array
    {
        return [
            'auth'        => self::err(-32504, 'Недостаточно привилегий', "Ruxsat yo'q", 'Insufficient privileges'),
            'method'      => self::err(-32601, 'Метод не найден', 'Metod topilmadi', 'Method not found'),
            'amount'      => self::err(-31001, 'Неверная сумма', "Noto'g'ri summa", 'Incorrect amount'),
            'tx'          => self::err(-31003, 'Транзакция не найдена', 'Tranzaksiya topilmadi', 'Transaction not found'),
            'perform'     => self::err(-31008, 'Невозможно выполнить операцию', "Amalni bajarib bo'lmaydi", 'Unable to perform'),
            'order'       => self::err(-31050, 'Заказ не найден', 'Buyurtma topilmadi', 'Order not found', 'order_id'),
            'unavailable' => self::err(-31051, 'Заказ уже оплачен или недоступен', "Buyurtma to'langan yoki mavjud emas", 'Order already paid or unavailable', 'order_id'),
            'busy'        => self::err(-31099, 'Заказ ожидает оплаты другой транзакции', "Buyurtma boshqa to'lovni kutmoqda", 'Order is awaiting another transaction', 'order_id'),
            'system'      => self::err(-32400, 'Системная ошибка', 'Tizim xatosi', 'System error'),
        ];
    }

    public static function handle(?string $authHeader, array $body): array
    {
        $id = $body['id'] ?? null;
        $key = config('shop.payme.key');
        if (! $key || ! hash_equals('Basic '.base64_encode("Paycom:{$key}"), (string) $authHeader)) {
            $res = ['id' => $id, 'error' => self::errors()['auth']];
        } elseif (! method_exists(self::class, 'm'.($body['method'] ?? ''))) {
            $res = ['id' => $id, 'error' => self::errors()['method']];
        } else {
            try {
                $res = ['id' => $id, 'result' => self::{'m'.$body['method']}($body['params'] ?? [])];
            } catch (RpcError $e) {
                $res = ['id' => $id, 'error' => self::errors()[$e->key]];
            } catch (\Throwable $e) {
                report($e);
                $res = ['id' => $id, 'error' => self::errors()['system']];
            }
        }
        PaymentLog::create(['provider' => 'payme:'.($body['method'] ?? '?'), 'request' => $body, 'response' => $res]);
        return $res;
    }

    private static function findOrder(array $p): Order
    {
        $id = $p['account']['order_id'] ?? null;
        $order = is_numeric($id) ? Order::with('items')->find((int) $id) : null;
        if (! $order) throw new RpcError('order');
        if (isset($p['amount']) && (int) $p['amount'] !== $order->total * 100) throw new RpcError('amount');
        return $order;
    }

    private static function checkPerform(array $p): Order
    {
        $order = self::findOrder($p);
        if ($order->status !== 'unpaid' || $order->expires_at->isPast()) throw new RpcError('unavailable');
        $clickPending = ClickTransaction::where('order_id', $order->id)->where('state', 0)->where('created_at', '>', now()->subMinutes(15))->exists();
        if ($clickPending) throw new RpcError('busy');
        return $order;
    }

    private static function now(): int
    {
        return (int) floor(microtime(true) * 1000);
    }

    private static function view(PaymeTransaction $t): array
    {
        return [
            'create_time'  => (int) $t->create_time,
            'perform_time' => (int) $t->perform_time,
            'cancel_time'  => (int) $t->cancel_time,
            'transaction'  => (string) $t->id,
            'state'        => (int) $t->state,
            'reason'       => $t->reason,
        ];
    }

    private static function mCheckPerformTransaction(array $p): array
    {
        $order = self::checkPerform($p);
        // чек (фискализация) отдаём, только если у всех позиций есть ИКПУ и код упаковки:
        // позиции с пустым code Payme отклоняет
        if ($order->items->contains(fn ($i) => ! $i->ikpu || ! $i->package_code)) {
            return ['allow' => true];
        }
        return [
            'allow'  => true,
            'detail' => [
                'receipt_type' => 0,
                'items'        => $order->items->map(fn ($i) => [
                    'title'        => mb_substr($i->title.($i->variant_label ? ' — '.$i->variant_label : ''), 0, 128),
                    'price'        => $i->price * 100,
                    'count'        => $i->qty,
                    'code'         => $i->ikpu,
                    'package_code' => $i->package_code,
                    'vat_percent'  => $i->vat_percent,
                ])->values()->all(),
            ],
        ];
    }

    private static function mCreateTransaction(array $p): array
    {
        $t = PaymeTransaction::where('payme_id', (string) $p['id'])->first();
        if ($t) {
            if ($t->state !== 1) throw new RpcError('perform');
            if (self::now() - $t->create_time > self::TIMEOUT_MS) {
                $t->update(['state' => -1, 'reason' => 4, 'cancel_time' => self::now()]);
                throw new RpcError('perform');
            }
            return ['create_time' => (int) $t->create_time, 'transaction' => (string) $t->id, 'state' => 1];
        }
        $order = self::checkPerform($p);
        if (PaymeTransaction::where('order_id', $order->id)->where('state', 1)->exists()) throw new RpcError('busy');
        $t = PaymeTransaction::create([
            'payme_id'    => (string) $p['id'],
            'order_id'    => $order->id,
            'amount'      => (int) $p['amount'],
            'state'       => 1,
            'payme_time'  => (int) $p['time'],
            'create_time' => self::now(),
        ]);
        return ['create_time' => (int) $t->create_time, 'transaction' => (string) $t->id, 'state' => 1];
    }

    private static function mPerformTransaction(array $p): array
    {
        $t = PaymeTransaction::where('payme_id', (string) $p['id'])->first();
        if (! $t) throw new RpcError('tx');
        if ($t->state === 2) return ['transaction' => (string) $t->id, 'perform_time' => (int) $t->perform_time, 'state' => 2];
        if ($t->state !== 1) throw new RpcError('perform');
        if (self::now() - $t->create_time > self::TIMEOUT_MS) {
            $t->update(['state' => -1, 'reason' => 4, 'cancel_time' => self::now()]);
            throw new RpcError('perform');
        }
        $t->update(['state' => 2, 'perform_time' => self::now()]);
        OrderService::markPaid($t->order_id, 'payme');
        return ['transaction' => (string) $t->id, 'perform_time' => (int) $t->perform_time, 'state' => 2];
    }

    private static function mCancelTransaction(array $p): array
    {
        $t = PaymeTransaction::where('payme_id', (string) $p['id'])->first();
        if (! $t) throw new RpcError('tx');
        if ($t->state < 0) return ['transaction' => (string) $t->id, 'cancel_time' => (int) $t->cancel_time, 'state' => (int) $t->state];
        $state = $t->state === 1 ? -1 : -2;
        $t->update(['state' => $state, 'reason' => isset($p['reason']) ? (int) $p['reason'] : null, 'cancel_time' => self::now()]);
        if ($state === -2) {
            // отмена после оплаты = возврат денег (инициируется в кабинете Payme Business)
            $order = Order::find($t->order_id);
            try {
                OrderService::setStatus($order, 'cancelled', 'payme', ['cancel_reason' => 'Payme reason '.($p['reason'] ?? ''), 'refund_mode' => 'payme']);
            } catch (\Throwable) {
            }
            OrderService::log($t->order_id, 'payme', 'refunded', ['reason' => $p['reason'] ?? null]);
        }
        return ['transaction' => (string) $t->id, 'cancel_time' => (int) $t->cancel_time, 'state' => $state];
    }

    private static function mCheckTransaction(array $p): array
    {
        $t = PaymeTransaction::where('payme_id', (string) $p['id'])->first();
        if (! $t) throw new RpcError('tx');
        return self::view($t);
    }

    private static function mGetStatement(array $p): array
    {
        $list = PaymeTransaction::whereBetween('payme_time', [(int) $p['from'], (int) $p['to']])->orderBy('payme_time')->get();
        return ['transactions' => $list->map(fn ($t) => [
            'id'      => $t->payme_id,
            'time'    => (int) $t->payme_time,
            'amount'  => (int) $t->amount,
            'account' => ['order_id' => (string) $t->order_id],
        ] + self::view($t))->values()->all()];
    }
}

class RpcError extends \Exception
{
    public function __construct(public string $key)
    {
        parent::__construct($key);
    }
}
