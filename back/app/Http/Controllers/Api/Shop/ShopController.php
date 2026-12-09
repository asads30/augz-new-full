<?php

namespace App\Http\Controllers\Api\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\CallbackRequest;
use App\Models\Shop\DownloadLink;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Services\Shop\FileService;
use App\Services\Shop\OrderService;
use App\Services\Shop\PayUrls;
use App\Services\Shop\Pricing;
use App\Services\Shop\Phone;
use App\Services\Shop\QrService;
use App\Services\Shop\ShopBot;
use App\Services\Shop\ShopException;
use App\Services\Shop\ShopSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ShopController extends Controller
{
    private function validate(Request $r, array $rules): array
    {
        $v = Validator::make($r->all(), $rules);
        if ($v->fails()) throw new ShopException('validation', 422);
        return $v->validated();
    }

    public function products(): JsonResponse
    {
        $list = Product::with('variants', 'variants.product')->where('is_visible', true)->orderBy('sort_order')->orderBy('id')->get();
        return response()->json(['data' => $list->map(fn (Product $p) => [
            'id'          => $p->id,
            'slug'        => $p->slug,
            'kind'        => $p->kind,
            'title'       => ['ru' => $p->title, 'uz' => $p->titleIn('uz'), 'en' => $p->titleIn('en')],
            'description' => ['ru' => (string) $p->description, 'uz' => $p->descriptionIn('uz'), 'en' => $p->descriptionIn('en')],
            'images'      => $p->images ?? [],
            'in_stock'    => $p->in_stock,
            'variants'    => $p->variants->map(fn ($v) => [
                'id'       => $v->id,
                'format'   => $v->format,
                'language' => $v->language,
                'label'    => ['ru' => $v->label, 'uz' => ($v->label_translations['uz'] ?? '') ?: $v->label, 'en' => ($v->label_translations['en'] ?? '') ?: $v->label],
                'price'    => $v->price,
                'image'    => $v->image,
                'in_stock' => $v->available(),
            ])->values(),
        ])->values()]);
    }

    /** Расчёт корзины с акциями (комплекты, PDF к печатной, опт). */
    public function quote(Request $r): JsonResponse
    {
        $d = $this->validate($r, [
            'lines' => ['required', 'array', 'min:1', 'max:30'], 'lines.*.variant_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:100'], 'locale' => ['nullable', 'in:ru,uz,en'],
        ]);
        return response()->json(Pricing::quote($d['lines'], $d['locale'] ?? 'ru'));
    }

    public function settings(): JsonResponse
    {
        $s = ShopSettings::all();
        return response()->json([
            'phones'          => array_values(array_filter($s['phones'])),
            'telegram'        => $s['telegram'],
            'work_hours'      => $s['work_hours'],
            'delivery_text'   => $s['delivery_text'],
            'pickup_address'  => $s['pickup_address'],
            'offer_text'      => $s['offer_text'],
            'is_working_time' => ShopSettings::isWorkingTime(),
            'bot_username'    => config('shop.telegram.username'),
            'payment_mode'    => config('shop.payment_mode'),
            'public'          => config('shop.public'),
            'promo'           => [
                'pdf_with_print_percent' => (int) $s['pdf_with_print_percent'],
                'wholesale_tiers'        => $s['wholesale_tiers'],
                'bundles'                => array_values(array_filter($s['bundles'], fn ($b) => $b['active'] ?? true)),
            ],
        ]);
    }

    public function store(Request $r): JsonResponse
    {
        $d = $this->validate($r, [
            'lines'              => ['required', 'array', 'min:1', 'max:30'],
            'lines.*.variant_id' => ['required', 'integer'],
            'lines.*.qty'        => ['required', 'integer', 'min:1', 'max:100'],
            'phone'              => ['required', 'string'],
            'locale'             => ['nullable', 'in:ru,uz,en'],
            'consent'            => ['accepted'],
            'utm'                => ['nullable', 'array'],
            'utm.*'              => ['nullable', 'string', 'max:200'],
            'referrer'           => ['nullable', 'string', 'max:500'],
        ]);
        $phone = Phone::normalize($d['phone']) ?? throw new ShopException('bad_phone');
        // антиспам: не больше 6 неоплаченных заказов с номера за час
        if (Order::where('phone', $phone)->where('status', 'unpaid')->where('created_at', '>', now()->subHour())->count() >= 6) {
            throw new ShopException('too_many_orders', 429);
        }
        $request = config('shop.payment_mode') === 'request';
        $order = OrderService::create($d['lines'], $phone, $d['locale'] ?? 'ru', [
            'utm' => $d['utm'] ?? null, 'referrer' => $d['referrer'] ?? null,
            // заявка не «сгорает» через 30 минут, как QR: менеджер может перезвонить позже
            'ttl_minutes' => $request ? 30 * 24 * 60 : null,
        ]);
        if ($request) OrderService::notify(fn (ShopBot $b) => $b->onNewRequest($order));
        return response()->json(['token' => $order->token, 'mode' => config('shop.payment_mode')], 201);
    }

    private function find(string $token): Order
    {
        return Order::with('items')->where('token', $token)->first() ?? throw new ShopException('not_found', 404);
    }

    public function show(string $token): JsonResponse
    {
        $o = $this->find($token);
        $online = config('shop.payment_mode') === 'online';
        $expired = $o->isExpired();
        $downloads = $o->paid_at && $o->status !== 'cancelled'
            ? DownloadLink::where('order_id', $o->id)->where('revoked', false)->orderBy('id')->get()
            : collect();
        $bot = config('shop.telegram.username');
        return response()->json([
            'number'                 => $o->id,
            'mode'                   => config('shop.payment_mode'),
            'status'                 => $o->status,
            'paid'                   => (bool) $o->paid_at,
            'expired'                => $expired,
            'expires_at'             => $o->expires_at->toIso8601String(),
            'total'                  => $o->total,
            'provider'               => $o->provider,
            'has_physical'           => $o->has_physical,
            'has_digital'            => $o->has_digital,
            'delivery_data_received' => (bool) $o->delivery_data_at,
            'items'                  => $o->items->map(fn ($i) => ['title' => $i->title, 'variant' => $i->variant_label, 'price' => $i->price, 'price_original' => $i->price_original, 'discount_note' => $i->discount_note, 'qty' => $i->qty, 'is_digital' => $i->is_digital]),
            'savings'                => (int) $o->items->sum(fn ($i) => (($i->price_original ?? $i->price) - $i->price) * $i->qty),
            'pay'                    => $online && $o->status === 'unpaid' && ! $expired ? ['click' => PayUrls::click($o), 'payme' => PayUrls::payme($o)] : null,
            'bot_link'               => $bot ? "https://t.me/{$bot}?start={$o->token}" : null,
            'downloads'              => $downloads->map(fn ($l) => [
                'title'      => $l->title,
                'url'        => rtrim(config('shop.api_url'), '/').'/api/shop/d/'.$l->token,
                'expires_at' => $l->expires_at->toIso8601String(),
                'left'       => max(0, $l->max_downloads - $l->downloads),
            ]),
            'fake_pay'               => $online && config('shop.fake_pay') && $o->status === 'unpaid',
        ]);
    }

    /** Лёгкий эндпоинт для опроса каждые 3–5 с */
    public function status(string $token): JsonResponse
    {
        $o = Order::where('token', $token)->first(['status', 'expires_at', 'paid_at']) ?? throw new ShopException('not_found', 404);
        return response()->json(['status' => $o->status, 'paid' => (bool) $o->paid_at, 'expired' => $o->isExpired()]);
    }

    public function qr(string $token, string $provider)
    {
        $o = $this->find($token);
        if (config('shop.payment_mode') !== 'online' || $o->status !== 'unpaid' || ! in_array($provider, ['click', 'payme'], true)) throw new ShopException('not_found', 404);
        $url = $provider === 'click' ? PayUrls::click($o) : PayUrls::payme($o);
        return response(QrService::svg($url), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'no-store']);
    }

    public function refresh(string $token): JsonResponse
    {
        $o = OrderService::refresh($this->find($token));
        return response()->json(['expires_at' => $o->expires_at->toIso8601String()]);
    }

    /** Только для разработки (SHOP_FAKE_PAY=true): имитация серверного уведомления об оплате. */
    public function fakePay(Request $r, string $token): JsonResponse
    {
        if (! config('shop.fake_pay')) throw new ShopException('not_found', 404);
        $o = $this->find($token);
        OrderService::markPaid($o->id, $r->input('provider') === 'payme' ? 'payme' : 'click');
        return response()->json(['ok' => true]);
    }

    public function callback(Request $r): JsonResponse
    {
        $d = $this->validate($r, [
            'name' => ['required', 'string', 'max:80'], 'phone' => ['required', 'string'],
            'utm' => ['nullable', 'array'], 'referrer' => ['nullable', 'string', 'max:500'],
        ]);
        $phone = Phone::normalize($d['phone']) ?? throw new ShopException('bad_phone');
        if (CallbackRequest::where('phone', $phone)->where('created_at', '>', now()->subHour())->count() >= 3) {
            throw new ShopException('too_many_requests', 429);
        }
        $c = CallbackRequest::create(['name' => trim($d['name']), 'phone' => $phone, 'utm' => $d['utm'] ?? null, 'referrer' => $d['referrer'] ?? null]);
        OrderService::notify(fn (ShopBot $b) => $b->onCallbackRequest($c));
        return response()->json(['ok' => true]);
    }

    /** Личная ссылка на PDF с водяным знаком */
    public function download(string $token)
    {
        $link = DownloadLink::with('order')->where('token', $token)->first();
        $fail = fn (string $msg) => response(
            "<!doctype html><meta charset=utf-8><meta name=viewport content='width=device-width'><body style='font:16px system-ui;padding:40px;max-width:520px;margin:auto'><h2>{$msg}</h2><p>Запросите новую ссылку в Telegram-боте или у менеджера.<br>Botda yangi havola so‘rang.<br>Request a new link in the Telegram bot.</p></body>",
            410, ['Content-Type' => 'text/html; charset=utf-8'],
        );
        if (! $link || $link->revoked || $link->order->status === 'cancelled') return $fail('Ссылка недействительна');
        if ($link->expires_at->isPast()) return $fail('Срок действия ссылки истёк');
        if ($link->downloads >= $link->max_downloads) return $fail('Лимит скачиваний исчерпан');
        $variant = \App\Models\Shop\Variant::find($link->variant_id);
        if (! $variant?->pdf_path) return $fail('Файл не найден');

        $file = FileService::watermarked($variant->pdf_path, $link->order_id, $link->order->phone, $variant->id);
        $link->increment('downloads');
        $name = preg_replace('/[^\p{L}\p{N} ._()-]/u', '', $link->title) ?: 'book';
        return response()->download($file, "{$name} — DXU.pdf", ['Content-Type' => 'application/pdf', 'Cache-Control' => 'no-store']);
    }
}
