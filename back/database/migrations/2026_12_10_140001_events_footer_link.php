<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ссылка «Мероприятия» в подвале вела в новости — теперь в раздел /events (если её не меняли в админке). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('footer_links')->where('href', '/news')->where('label->ru', 'Мероприятия')->update(['href' => '/events', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('footer_links')->where('href', '/events')->where('label->ru', 'Мероприятия')->update(['href' => '/news']);
    }
};
