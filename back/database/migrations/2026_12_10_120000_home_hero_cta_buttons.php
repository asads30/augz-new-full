<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Главная, этап 1: кнопки первого экрана «О нас / Наши услуги» → «Вступить в АУГЗ / Подать жалобу».
 * Меняем только если в админке остались исходные значения — правки администратора не трогаем.
 * Дальше кнопки по-прежнему редактируются в админке: Страницы → Главная → Hero.
 */
return new class extends Migration
{
    private const NEW = [
        'btn_primary' => ['href' => '/membership#form', 'label' => ['ru' => 'Вступить в АУГЗ', 'uz' => "DXIUga a'zo bo'lish", 'en' => 'Join AUGZ']],
        'btn_secondary' => ['href' => '/report', 'label' => ['ru' => 'Подать жалобу', 'uz' => 'Shikoyat berish', 'en' => 'File a complaint']],
    ];

    private const OLD = [
        'btn_primary' => ['href' => ['/about', '#about'], 'ru' => 'О нас', 'label' => ['ru' => 'О нас', 'uz' => 'Biz haqimizda', 'en' => 'About us'], 'to' => '/about'],
        'btn_secondary' => ['href' => ['/services', '#services'], 'ru' => 'Наши услуги', 'label' => ['ru' => 'Наши услуги', 'uz' => 'Xizmatlarimiz', 'en' => 'Our services'], 'to' => '/services'],
    ];

    public function up(): void
    {
        $this->swap(function (array $btn, string $key) {
            $old = self::OLD[$key];
            $untouched = in_array($btn['href'] ?? null, $old['href'], true) && ($btn['label']['ru'] ?? null) === $old['ru'];
            return $untouched ? self::NEW[$key] : null;
        });
    }

    public function down(): void
    {
        $this->swap(function (array $btn, string $key) {
            $new = self::NEW[$key];
            if (($btn['href'] ?? null) !== $new['href'] || ($btn['label']['ru'] ?? null) !== $new['label']['ru']) return null;
            return ['href' => self::OLD[$key]['to'], 'label' => self::OLD[$key]['label']];
        });
    }

    private function swap(callable $replace): void
    {
        $row = DB::table('pages')->where('slug', 'home')->first();
        if (! $row) return;
        $content = json_decode($row->content, true);
        if (! is_array($content['hero'] ?? null)) return;
        $changed = false;
        foreach (['btn_primary', 'btn_secondary'] as $key) {
            $next = $replace((array) ($content['hero'][$key] ?? []), $key);
            if ($next !== null) {
                $content['hero'][$key] = $next;
                $changed = true;
            }
        }
        if ($changed) {
            DB::table('pages')->where('id', $row->id)->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            Cache::forget('page:home'); // PageController кеширует страницу на час
        }
    }
};
