<?php

namespace App\Services\Shop;

use Illuminate\Support\Facades\Http;

/** GA4 Measurement Protocol — серверные события («данные доставки отправлены»). */
class Ga4
{
    public static function event(?string $clientId, string $name, array $params): void
    {
        $id = config('shop.ga4.measurement_id');
        $secret = config('shop.ga4.api_secret');
        if (! $id || ! $secret) return;
        try {
            Http::timeout(3)->post("https://www.google-analytics.com/mp/collect?measurement_id={$id}&api_secret={$secret}", [
                'client_id' => $clientId ?: 'srv.'.time(),
                'events'    => [['name' => $name, 'params' => $params]],
            ]);
        } catch (\Throwable) {
        }
    }
}
