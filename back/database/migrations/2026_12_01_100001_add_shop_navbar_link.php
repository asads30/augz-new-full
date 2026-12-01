<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Пункт меню «Магазин» между «Нормативные документы» и «Контакты». */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('navbar_links')->where('href', '/shop')->exists()) return;
        $contacts = DB::table('navbar_links')->where('href', '/contacts')->value('position');
        $position = $contacts ?? ((int) DB::table('navbar_links')->max('position') + 1);
        if ($contacts) DB::table('navbar_links')->where('position', '>=', $contacts)->increment('position');
        DB::table('navbar_links')->insert([
            'label'      => json_encode(['ru' => 'Магазин', 'uz' => "Do'kon", 'en' => 'Shop'], JSON_UNESCAPED_UNICODE),
            'href'       => '/shop',
            'position'   => $position,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('navbar_links')->where('href', '/shop')->delete();
    }
};
