<?php

use Database\Seeders\RegistryDictionarySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Типы членства «Заказчик» и «Бесплатное членство» (для импорта из «Договора резидентства АУГЗ.xlsx»).
 * Сидер добавляет только недостающие записи — правки справочников из админки не трогаются.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RegistryDictionarySeeder())->run();
    }

    public function down(): void
    {
        $used = DB::table('registry_members')->whereIn('membership_type', ['customer', 'free'])->exists();
        if (! $used) {
            DB::table('registry_dictionaries')->where('kind', 'membership_type')->whereIn('code', ['customer', 'free'])->delete();
        }
    }
};
