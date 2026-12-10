<?php

namespace App\Services\Seo;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * IndexNow (https://www.indexnow.org): POST списка адресов — поисковики переобходят их в течение минут, а не дней.
 * Ключ не секретный по протоколу: он лежит открыто на сайте (https://dxu.uz/indexnow-key.txt, отдаёт front),
 * здесь он только детерминированно выводится из APP_KEY, чтобы не заводить ещё одну переменную окружения.
 */
class IndexNow
{
    const LOCALES = ['', '/uz', '/en'];

    public static function key(): string
    {
        return substr(hash_hmac('sha256', 'indexnow', (string) config('app.key')), 0, 32);
    }

    public static function enabled(): bool
    {
        return (bool) config('seo.indexnow');
    }

    /** Пути без языкового префикса ('/news/15') → адреса на всех трёх языках. */
    public static function urls(array $paths): array
    {
        $site = config('seo.site_url');
        $out = [];
        foreach ($paths as $p) {
            foreach (self::LOCALES as $l) {
                $out[] = $site.$l.($p === '/' ? '' : $p);
            }
        }
        return array_values(array_unique($out));
    }

    /** @return int HTTP-код ответа (200/202 — принято), 0 — выключено или ошибка сети */
    public static function submit(array $paths): int
    {
        if (! self::enabled() || ! $paths) return 0;
        $site = config('seo.site_url');
        try {
            $res = Http::timeout(8)->acceptJson()->post(config('seo.indexnow_endpoint'), [
                'host'        => parse_url($site, PHP_URL_HOST),
                'key'         => self::key(),
                'keyLocation' => $site.'/indexnow-key.txt',
                'urlList'     => array_slice(self::urls($paths), 0, 10000),
            ]);
            if (! in_array($res->status(), [200, 202], true)) {
                Log::warning('IndexNow: '.$res->status().' '.mb_substr($res->body(), 0, 300));
            }
            return $res->status();
        } catch (\Throwable $e) {
            Log::warning('IndexNow: '.$e->getMessage());
            return 0;
        }
    }

    /** Отправить после ответа админке — сохранение новости не ждёт внешнего сервиса. */
    public static function later(array $paths): void
    {
        if (! self::enabled()) return;
        app()->terminating(fn () => self::submit($paths));
    }
}
