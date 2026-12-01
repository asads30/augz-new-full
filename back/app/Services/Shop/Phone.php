<?php

namespace App\Services\Shop;

class Phone
{
    /** +998XXXXXXXXX или null */
    public static function normalize(?string $raw): ?string
    {
        $d = preg_replace('/\D/', '', (string) $raw);
        if (strlen($d) === 9) $d = '998'.$d;
        return preg_match('/^998\d{9}$/', $d) ? '+'.$d : null;
    }

    public static function format(?string $p): string
    {
        $d = preg_replace('/\D/', '', (string) $p);
        if (strlen($d) !== 12) return (string) $p;
        return sprintf('+%s %s %s-%s-%s', substr($d, 0, 3), substr($d, 3, 2), substr($d, 5, 3), substr($d, 8, 2), substr($d, 10, 2));
    }

    public static function sum(int $n, string $locale = 'ru'): string
    {
        $cur = ['ru' => 'сум', 'uz' => "so'm", 'en' => 'UZS'][$locale] ?? 'сум';
        return number_format($n, 0, '', ' ').' '.$cur;
    }
}
