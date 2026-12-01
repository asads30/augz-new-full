<?php

namespace App\Http\Controllers\Api\Shop;

use App\Http\Controllers\Controller;
use App\Services\Shop\ClickService;
use App\Services\Shop\PaymeService;
use App\Services\Shop\ShopBot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Серверные уведомления Click / Payme и webhook Telegram. Статус оплаты меняется только здесь. */
class WebhookController extends Controller
{
    public function clickPrepare(Request $r): JsonResponse
    {
        $res = ClickService::handle($r->all(), '0');
        ClickService::log('prepare', $r->all(), $res);
        return response()->json($res);
    }

    public function clickComplete(Request $r): JsonResponse
    {
        $res = ClickService::handle($r->all(), '1');
        ClickService::log('complete', $r->all(), $res);
        return response()->json($res);
    }

    public function payme(Request $r): JsonResponse
    {
        return response()->json(PaymeService::handle($r->header('Authorization'), $r->json()->all()));
    }

    public function telegram(Request $r, ShopBot $bot): JsonResponse
    {
        $secret = config('shop.telegram.webhook_secret');
        if (! $secret || ! hash_equals($secret, (string) $r->header('X-Telegram-Bot-Api-Secret-Token'))) {
            return response()->json(['ok' => false], 403);
        }
        try {
            $bot->handleUpdate($r->all());
        } catch (\Throwable $e) {
            report($e);
        }
        return response()->json(['ok' => true]);
    }
}
