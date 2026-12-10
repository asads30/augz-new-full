<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Стандартный вход admin@admin.ru / 123123 — только для локальной разработки и демо.
 * Существующему пользователю пароль не сбрасывается (на dxu.uz этот вход закрыт 10.12.2026),
 * а в production учётка не создаётся вовсе — там пользователей заводят через ops/dxu-user.sh.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('AdminUserSeeder: production — стандартный вход не создаётся (ops/dxu-user.sh)');
            return;
        }

        User::firstOrCreate(
            ['email' => 'admin@admin.ru'],
            ['name' => 'Admin', 'password' => Hash::make('123123')],
        );
    }
}
