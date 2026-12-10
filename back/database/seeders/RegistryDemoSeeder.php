<?php

namespace Database\Seeders;

use App\Models\Registry\Member;
use App\Models\Registry\Partner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Демо-данные реестра для локальной разработки. На боевом сервере не запускается (APP_ENV=production).
 * Все организации и люди вымышлены.
 */
class RegistryDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') || Member::exists()) return;

        $logo = function (string $text, string $color) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 160"><rect x="8" y="40" width="80" height="80" rx="18" fill="'.$color.'"/>'
                .'<text x="104" y="98" font-family="Arial" font-weight="700" font-size="44" fill="#1f2937">'.htmlspecialchars($text).'</text></svg>';
            $path = 'registry/demo/'.md5($text).'.svg';
            Storage::disk('public')->put($path, $svg);
            return asset("storage/{$path}");
        };

        $today = Carbon::today();
        $companies = [
            ['Qurilish Invest', 'ООО «Курилиш Инвест»', 'construction', 'tashkent-city', ['supplier'], '#D1832C', 'active', 300],
            ['Raqam Soft', 'ООО «Ракам Софт»', 'it', 'tashkent-city', ['supplier', 'consulting'], '#2563eb', 'active', 200],
            ['Shifo Farm', 'ООО «Шифо Фарм»', 'medicine', 'samarkand', ['supplier'], '#16a34a', 'active', 20],
            ['Tender Pro', 'ООО «Тендер Про»', 'consulting', 'tashkent-city', ['broker', 'consulting'], '#7c3aed', 'active', 120],
            ['Farg‘ona Mebel', 'ООО «Фергана Мебель»', 'furniture', 'fergana', ['supplier'], '#b45309', 'suspended', 90],
            ['Buxoro Agro', 'ООО «Бухара Агро»', 'agriculture', 'bukhara', ['supplier', 'customer'], '#65a30d', 'active', 240],
            ['Energo Servis', 'АО «Энерго Сервис»', 'energy', 'navoi', ['supplier'], '#0891b2', 'active', -5],
        ];
        foreach ($companies as $i => [$uz, $ru, $industry, $region, $roles, $color, $status, $days]) {
            $joined = $today->copy()->subDays(365 - $days)->subYears($i % 3);
            Member::create([
                'type' => 'company', 'slug' => Member::makeSlug(['uz' => $uz]),
                'certificate_number' => Member::nextCertificateNumber((int) $joined->year),
                'status' => $status, 'membership_type' => 'full', 'joined_at' => $joined, 'expires_at' => $today->copy()->addDays($days),
                'council_member' => $i === 0,
                'name' => ['ru' => $ru, 'uz' => "\"{$uz}\" MChJ", 'en' => "{$uz} LLC"],
                'short_name' => ['ru' => $uz, 'uz' => $uz, 'en' => $uz],
                'legal_form' => str_starts_with($ru, 'АО') ? 'АО' : 'ООО',
                'inn' => (string) (301000000 + $i * 1111), 'industry' => $industry,
                'industries_extra' => $i % 2 ? ['services'] : [], 'okved' => '41.20',
                'region' => $region, 'legal_address' => 'г. Ташкент, ул. Примерная, '.(10 + $i),
                'founded_year' => 2005 + $i, 'employees' => ['11-50', '51-250', '1-10'][$i % 3],
                'head_name' => 'Иванов Иван Иванович', 'head_position' => 'Директор', 'head_public' => $i % 2 === 0,
                'image' => $i === 6 ? null : $logo($uz, $color),
                'description' => ['ru' => "Компания «{$uz}» — участник государственных закупок с ".(2005 + $i).' года. Демо-запись для разработки.'],
                'products' => ['Поставка оборудования', 'Монтаж', 'Сервис'],
                'procurement_roles' => $roles, 'platforms' => ['uzex', 'xarid-uzex'],
                'contacts' => ['phone' => '+998 71 200 00 0'.$i, 'email' => 'info@example.uz', 'website' => 'https://example.uz'],
                'contact_person' => ['name' => 'Контактное лицо', 'phone' => '+998 90 000 00 0'.$i],
                'consent_file' => 'registry-private/consents/demo.pdf', 'consent_date' => $joined,
            ]);
        }

        $people = [
            ['Алишер Каримов', 'Alisher Karimov', 'procurement-specialist', 'tashkent-city', ['tender-academy']],
            ['Дилноза Юсупова', 'Dilnoza Yusupova', 'lawyer', 'samarkand', ['cips']],
            ['Бахтиёр Рахимов', 'Baxtiyor Rahimov', 'broker', 'tashkent-region', ['broker-license', 'tender-academy']],
            ['Нигора Азимова', 'Nigora Azimova', 'teacher', 'fergana', []],
        ];
        $firm = Member::where('type', 'company')->first();
        foreach ($people as $i => [$ru, $uz, $spec, $region, $certs]) {
            Member::create([
                'type' => 'person', 'slug' => Member::makeSlug(['uz' => $uz]),
                'certificate_number' => Member::nextCertificateNumber(), 'status' => 'active', 'membership_type' => $i ? 'full' : 'expert',
                'joined_at' => $today->copy()->subMonths(3 + $i), 'expires_at' => $today->copy()->addMonths(9 - $i),
                'name' => ['ru' => $ru, 'uz' => $uz, 'en' => $uz], 'region' => $region, 'specialization' => $spec,
                'description' => ['ru' => 'Опыт в государственных закупках, сопровождение тендеров. Демо-запись.'],
                'experience_years' => 3 + $i * 2,
                'certificates' => array_map(fn ($c) => ['code' => $c, 'name' => match ($c) { 'cips' => 'CIPS Level 4', 'tender-academy' => 'Tender Academy', default => 'Лицензия брокера' }, 'issuer' => '—', 'year' => 2024], $certs),
                'workplace' => $i === 0 ? $firm->name['ru'] : null, 'position' => $i === 0 ? 'Руководитель тендерного отдела' : null,
                'workplace_member_id' => $i === 0 ? $firm->id : null,
                'contacts' => ['email' => 'person'.$i.'@example.uz', 'telegram' => '@example'],
                'pinfl' => '3'.str_pad((string) ($i + 1), 13, '0', STR_PAD_LEFT), 'pinfl_hash' => Member::pinflHash('3'.str_pad((string) ($i + 1), 13, '0', STR_PAD_LEFT)),
                'personal_phone' => '+998 90 111 22 3'.$i,
                'consent_file' => $i === 3 ? null : 'registry-private/consents/demo.pdf', 'consent_date' => $today,
                'consent_fields' => $i === 1 ? ['workplace'] : ['photo', 'workplace', 'contacts'], 'consent_indexing' => $i !== 1,
            ]);
        }

        $partners = [
            ['UzEx', 'Узбекская республиканская товарно-сырьевая биржа', 'platform', '#0f766e', 'memorandum', 400],
            ['Tender Academy', 'Tender Academy', 'education', '#D1832C', 'agreement', 200],
            ['CCI', 'Торгово-промышленная палата', 'business', '#1d4ed8', 'memorandum', -30],
            ['Procure Forum', 'Международный форум закупщиков', 'international', '#9333ea', 'contract', 25],
        ];
        foreach ($partners as $i => [$short, $ru, $type, $color, $kind, $days]) {
            $p = Partner::create([
                'slug' => Partner::makeSlug(['en' => $short]), 'name' => ['ru' => $ru, 'uz' => $short, 'en' => $short],
                'logo' => $logo($short, $color), 'partner_type' => $type, 'country' => 'Узбекистан',
                'about' => ['ru' => "{$ru} — партнёр ассоциации. Демо-запись."], 'website' => 'https://example.uz',
                'is_published' => true, 'show_on_home' => true, 'sort_order' => $i + 1,
            ]);
            $p->documents()->create([
                'kind' => $kind, 'number' => 'М-'.(10 + $i), 'signed_at' => $today->copy()->subDays(365 - $days)->subYear(),
                'valid_until' => $today->copy()->addDays($days),
                'subject' => ['ru' => 'Обмен информацией, совместные обучающие мероприятия и методическая поддержка участников закупок.'],
            ]);
        }
    }
}
