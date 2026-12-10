<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            NewsArticleSeeder::class,
            VideoSeeder::class,
            PageSeeder::class,
            ServiceSeeder::class,
            LeaderSeeder::class,
            MembershipPlanSeeder::class,
            TestimonialSeeder::class,
            SettingsSeeder::class,
            TradingPlatformSeeder::class,
            FooterSeeder::class,
            NavbarSeeder::class,
            RegulatoryDocumentSeeder::class,
            RegistryDictionarySeeder::class,
            RegistryDemoSeeder::class,
        ]);
    }
}
