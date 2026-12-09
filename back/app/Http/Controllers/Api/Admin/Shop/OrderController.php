<?php

namespace App\Http\Controllers\Api\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\Order;
use App\Services\Shop\ClickService;
use App\Services\Shop\OrderService;
use App\Services\Shop\PayUrls;
use App\Services\Shop\Phone;
use App\Services\Shop\ShopBot;
use App\Services\Shop\ShopException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class OrderController extends Controller
{
    private function check(Request $r, array $rules): array
    {
        $v = Validator::make($r->all(), $rules);
        if ($v->fails()) throw new ShopException('validation: '.$v->errors()->first(), 422);
        return $v->validated();
    }

    private function actor(Request $r): string
    {
        return $r->user()->name.' (#'.$r->user()->id.')';
    }

    public function index(Request $r): JsonResponse
    {
        $q = Order::with(['items', 'manager:id,name'])->orderByDesc('id');
        if ($s = $r->query('status')) $q->where('status', $s);
        if ($term = preg_replace('/\D/', '', (string) $r->query('q'))) {
            $q->where(fn ($w) => $w->where('phone', 'like', "%{$term}%")->orWhere('recipient_phone', 'like', "%{$term}%")
                ->when(strlen($term) < 9, fn ($w) => $w->orWhere('id', (int) $term)));
        }
        $page = $q->paginate(50);
        $counts = Order::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        return response()->json(['data' => $page->items(), 'total' => $page->total(), 'last_page' => $page->lastPage(), 'counts' => $counts]);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['items', 'events', 'downloads', 'manager:id,name']);
        return response()->json($order->toArray() + [
            'pay_urls' => $order->status === 'unpaid' ? ['click' => PayUrls::click($order), 'payme' => PayUrls::payme($order)] : null,
            'pay_page' => PayUrls::payPage($order),
        ]);
    }

    /** Заказ по звонку: менеджер собирает состав и отправляет клиенту ссылку на оплату. */
    public function store(Request $r): JsonResponse
    {
        $d = $this->check($r, [
            'lines' => ['required', 'array', 'min:1'], 'lines.*.variant_id' => ['required', 'integer'], 'lines.*.qty' => ['required', 'integer', 'min:1'],
            'phone' => ['required', 'string'], 'locale' => ['nullable', 'in:ru,uz,en'], 'comment' => ['nullable', 'string'],
        ]);
        $phone = Phone::normalize($d['phone']) ?? throw new ShopException('bad_phone');
        // ссылка на оплату от менеджера живёт сутки
        $o = OrderService::create($d['lines'], $phone, $d['locale'] ?? 'ru', [
            'source' => 'manager', 'actor' => $this->actor($r), 'comment' => $d['comment'] ?? null, 'ttl_minutes' => 24 * 60,
        ]);
        return response()->json(['id' => $o->id, 'pay_page' => PayUrls::payPage($o)], 201);
    }

    public function setStatus(Request $r, Order $order): JsonResponse
    {
        $d = $this->check($r, ['status' => ['required', 'in:'.implode(',', Order::STATUSES)], 'reason' => ['nullable', 'string']]);
        // отмену оплаченного заказа (возврат) делает только администратор — через refund
        if ($d['status'] === 'cancelled' && $order->paid_at) throw new ShopException('use_refund', 403);
        $extra = $d['status'] === 'cancelled' ? ['cancel_reason' => $d['reason'] ?? null] : [];
        return response()->json(OrderService::setStatus($order, $d['status'], $this->actor($r), $extra));
    }

    /** Режим заявок: менеджер принял оплату (перевод, наличные, терминал) и отмечает заказ оплаченным. */
    public function markPaid(Request $r, Order $order): JsonResponse
    {
        if ($order->status !== 'unpaid') throw new ShopException('not_unpaid');
        OrderService::markPaid($order->id, 'manual', $this->actor($r));
        return response()->json($order->fresh());
    }

    public function refund(Request $r, Order $order): JsonResponse
    {
        ProductController::adminOnly($r);
        $d = $this->check($r, ['reason' => ['required', 'string'], 'manual' => ['boolean']]);
        if (! $order->paid_at) throw new ShopException('not_paid');
        $mode = 'manual';
        $api = null;
        if (empty($d['manual']) && $order->provider === 'click') {
            $api = ClickService::refund($order);
            if (! $api['ok']) throw new ShopException('refund_failed', 502);
            $mode = 'click_api';
        }
        // Payme: возврат делается в кабинете Payme Business → придёт CancelTransaction
        OrderService::log($order->id, $this->actor($r), 'refund', ['refund_mode' => $mode, 'api' => $api]);
        return response()->json(OrderService::setStatus($order, 'cancelled', $this->actor($r), ['cancel_reason' => $d['reason'], 'refund_mode' => $mode]));
    }

    public function update(Request $r, Order $order): JsonResponse
    {
        $d = $this->check($r, [
            'ship_service' => ['nullable', 'string'], 'ship_tariff' => ['nullable', 'string'], 'tracking' => ['nullable', 'string'],
            'delivery_method' => ['nullable', 'in:tashkent,region,pickup'], 'region' => ['nullable', 'string'], 'address' => ['nullable', 'string'],
            'address_note' => ['nullable', 'string'], 'recipient_name' => ['nullable', 'string'], 'recipient_phone' => ['nullable', 'string'],
            'comment' => ['nullable', 'string'], 'manager_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $changed = array_filter($d, fn ($v, $k) => $order->{$k} != $v, ARRAY_FILTER_USE_BOTH);
        $order->update($d);
        if ($changed) OrderService::log($order->id, $this->actor($r), 'edit', $changed);
        // менеджер вручную внёс адрес (клиент не дошёл до бота) — заказ становится «Новым»
        if ($order->status === 'paid_awaiting_data' && ! empty($d['address']) && ! $order->delivery_data_at) {
            $order->update(['delivery_data_at' => now()]);
            OrderService::setStatus($order, 'new', $this->actor($r));
        }
        return response()->json($order->fresh());
    }

    public function comment(Request $r, Order $order): JsonResponse
    {
        $d = $this->check($r, ['text' => ['required', 'string', 'max:2000']]);
        OrderService::log($order->id, $this->actor($r), 'comment', ['text' => $d['text']]);
        return response()->json(['ok' => true]);
    }

    public function reissueDownloads(Request $r, Order $order): JsonResponse
    {
        if (! $order->paid_at || ! $order->has_digital) throw new ShopException('not_applicable');
        OrderService::issueDownloads($order, $this->actor($r));
        OrderService::notify(fn (ShopBot $b) => $b->onDownloadsReissued($order));
        return response()->json(['ok' => true]);
    }

    /** Выгрузка за период в Excel с UTM — это и есть отчёт. */
    public function export(Request $r)
    {
        $d = $this->check($r, ['from' => ['required', 'date'], 'to' => ['required', 'date']]);
        $orders = Order::with(['items', 'manager'])
            ->whereBetween('created_at', [$d['from'].' 00:00:00', $d['to'].' 23:59:59'])->orderBy('id')->get();
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $w = new Writer();
        $w->openToFile($tmp);
        $w->addRow(Row::fromValues(['№', 'Дата', 'Статус', 'Сумма', 'Оплата', 'Оплачен', 'Состав', 'Телефон', 'Получатель', 'Способ', 'Адрес',
            'Служба', 'Трек', 'Менеджер', 'Источник', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'Referrer']));
        $fmt = fn ($dt) => $dt ? $dt->timezone('Asia/Tashkent')->format('d.m.Y H:i') : '';
        foreach ($orders as $o) {
            $u = $o->utm ?? [];
            $w->addRow(Row::fromValues([
                $o->id, $fmt($o->created_at), $o->status, $o->total, (string) $o->provider, $fmt($o->paid_at),
                $o->items->map(fn ($i) => $i->title.($i->variant_label ? " ({$i->variant_label})" : '')." ×{$i->qty}")->implode('; '),
                $o->phone, trim($o->recipient_name.' '.$o->recipient_phone), (string) $o->delivery_method,
                implode(', ', array_filter([$o->region, $o->address, $o->address_note])) ?: ($o->lat ? "{$o->lat},{$o->lng}" : ''),
                (string) $o->ship_service, (string) $o->tracking, (string) $o->manager?->name, $o->source,
                $u['utm_source'] ?? '', $u['utm_medium'] ?? '', $u['utm_campaign'] ?? '', $u['utm_content'] ?? '', $u['utm_term'] ?? '', (string) $o->referrer,
            ]));
        }
        $w->close();
        return response()->download($tmp, "shop_orders_{$d['from']}_{$d['to']}.xlsx")->deleteFileAfterSend();
    }
}
