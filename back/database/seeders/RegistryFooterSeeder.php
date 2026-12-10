<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Ссылки реестра в футере — в колонку, где есть «/membership». Повторный запуск ничего не дублирует. */
class RegistryFooterSeeder extends Seeder
{
    private const LINKS = [
        ['/members/companies', 'Реестр членов', "A'zolar reyestri", 'Member register'],
        ['/partners', 'Партнёры', 'Hamkorlar', 'Partners'],
        ['/verify', 'Проверить свидетельство', 'Guvohnomani tekshirish', 'Verify a certificate'],
    ];

    public function run(): void
    {
        $column = DB::table('footer_links')->where('href', '/membership')->value('footer_column_id');
        if (! $column) return;
        $pos = (int) DB::table('footer_links')->where('footer_column_id', $column)->max('position');
        foreach (self::LINKS as [$href, $ru, $uz, $en]) {
            if (DB::table('footer_links')->where('href', $href)->exists()) continue;
            DB::table('footer_links')->insert([
                'footer_column_id' => $column, 'href' => $href, 'position' => ++$pos,
                'label' => json_encode(compact('ru', 'uz', 'en'), JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
