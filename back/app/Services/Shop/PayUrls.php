<?php

namespace App\Services\Shop;

use App\Models\Shop\Order;

class PayUrls
{
    public static function payPage(Order $o): string
    {
        $prefix = $o->locale === 'ru' ? '' : '/'.$o->locale;
        return rtrim(config('shop.site_url'), '/')."{$prefix}/shop/pay/{$o->token}";
    }

    public static function click(Order $o): string
    {
        return 'https://my.click.uz/services/pay?'.http_build_query([
            'service_id'        => config('shop.click.service_id'),
            'merchant_id'       => config('shop.click.merchant_id'),
            'amount'            => number_format($o->total, 2, '.', ''),
            'transaction_param' => (string) $o->id,
            'return_url'        => self::payPage($o),
        ]);
    }

    public static function payme(Order $o): string
    {
        $lang = in_array($o->locale, ['uz', 'en'], true) ? $o->locale : 'ru';
        $params = 'm='.config('shop.payme.merchant_id').';ac.order_id='.$o->id.';a='.($o->total * 100).";l={$lang};c=".self::payPage($o);
        $host = config('shop.payme.test') ? 'https://checkout.test.paycom.uz' : 'https://checkout.paycom.uz';
        return $host.'/'.base64_encode($params);
    }
}
