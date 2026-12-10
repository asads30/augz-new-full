<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Пункт меню «Реестр» с выпадающим списком сразу после «Членство». Повторный запуск ничего не дублирует. */
class RegistryNavbarSeeder extends Seeder
{
    private const CHILDREN = [
        ['/members/companies', 'Члены — юридические лица', "A'zolar — yuridik shaxslar", 'Members — companies'],
        ['/members/people', 'Члены — физические лица', "A'zolar — jismoniy shaxslar", 'Members — individuals'],
        ['/partners', 'Партнёры', 'Hamkorlar', 'Partners'],
        ['/verify', 'Проверить свидетельство', 'Guvohnomani tekshirish', 'Verify a certificate'],
    ];

    public function run(): void
    {
        if (DB::table('navbar_links')->where('href', '/members')->whereNull('parent_id')->exists()) return;
        $after = DB::table('navbar_links')->where('href', '/membership')->whereNull('parent_id')->value('position');
        $position = $after !== null ? $after + 1 : ((int) DB::table('navbar_links')->max('position') + 1);
        DB::table('navbar_links')->whereNull('parent_id')->where('position', '>=', $position)->increment('position');
        $now = now();
        $parent = DB::table('navbar_links')->insertGetId([
            'label' => json_encode(['ru' => 'Реестр', 'uz' => 'Reyestr', 'en' => 'Registry'], JSON_UNESCAPED_UNICODE),
            'href' => '/members', 'position' => $position, 'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach (self::CHILDREN as $i => [$href, $ru, $uz, $en]) {
            DB::table('navbar_links')->insert([
                'parent_id' => $parent, 'label' => json_encode(compact('ru', 'uz', 'en'), JSON_UNESCAPED_UNICODE),
                'href' => $href, 'position' => $i + 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}
