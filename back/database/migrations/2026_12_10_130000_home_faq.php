<?php

use Database\Seeders\Data\HomeFaq;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Главная: блок «Частые вопросы» (content.faq). Добавляется, только если его ещё нет —
 * правки из админки не перезаписываются. Редактирование: Страницы → Главная → «Вопросы и ответы».
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('pages')->where('slug', 'home')->first();
        if (! $row) return;
        $content = json_decode($row->content, true) ?: [];
        if (! empty($content['faq'])) return;
        $content['faq'] = HomeFaq::content();
        DB::table('pages')->where('slug', 'home')->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        Cache::forget('page:home');
    }

    public function down(): void
    {
        $row = DB::table('pages')->where('slug', 'home')->first();
        if (! $row) return;
        $content = json_decode($row->content, true) ?: [];
        unset($content['faq']);
        DB::table('pages')->where('slug', 'home')->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE)]);
        Cache::forget('page:home');
    }
};
