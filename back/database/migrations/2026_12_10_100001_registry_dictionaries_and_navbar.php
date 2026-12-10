<?php

use Database\Seeders\RegistryDictionarySeeder;
use Database\Seeders\RegistryFooterSeeder;
use Database\Seeders\RegistryNavbarSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1) Справочники реестра (регионы, отрасли, …) — чтобы на сервере не нужен был отдельный db:seed.
 * 2) Вложенные пункты меню (parent_id) и пункт «Реестр» с выпадающим списком сразу после «Членство».
 * 3) Ссылки реестра в футере.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RegistryDictionarySeeder())->run();

        if (! Schema::hasColumn('navbar_links', 'parent_id')) {
            Schema::table('navbar_links', function (Blueprint $t) {
                $t->foreignId('parent_id')->nullable()->after('id')->constrained('navbar_links')->cascadeOnDelete();
            });
        }

        (new RegistryNavbarSeeder())->run();
        (new RegistryFooterSeeder())->run();
    }

    public function down(): void
    {
        DB::table('navbar_links')->where('href', '/members')->whereNull('parent_id')->delete();
        DB::table('footer_links')->whereIn('href', ['/members/companies', '/partners', '/verify'])->delete();
        if (Schema::hasColumn('navbar_links', 'parent_id')) {
            Schema::table('navbar_links', function (Blueprint $t) {
                $t->dropConstrainedForeignId('parent_id');
            });
        }
    }
};
