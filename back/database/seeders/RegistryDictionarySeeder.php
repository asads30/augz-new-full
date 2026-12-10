<?php

namespace Database\Seeders;

use App\Models\Registry\Dictionary;
use Illuminate\Database\Seeder;

/**
 * Стартовые справочники реестра. Повторный запуск безопасен: существующие записи не перезаписываются
 * (их могли поправить в админке), добавляются только недостающие.
 * Запускается миграцией 2026_12_10_100001 — на боевом сервере отдельный db:seed не нужен.
 */
class RegistryDictionarySeeder extends Seeder
{
    public const DATA = [
        'region' => [
            'tashkent-city'   => ['г. Ташкент', 'Toshkent shahri', 'Tashkent city'],
            'karakalpakstan'  => ['Республика Каракалпакстан', "Qoraqalpog'iston Respublikasi", 'Republic of Karakalpakstan'],
            'andijan'         => ['Андижанская область', 'Andijon viloyati', 'Andijan region'],
            'bukhara'         => ['Бухарская область', 'Buxoro viloyati', 'Bukhara region'],
            'jizzakh'         => ['Джизакская область', 'Jizzax viloyati', 'Jizzakh region'],
            'kashkadarya'     => ['Кашкадарьинская область', 'Qashqadaryo viloyati', 'Kashkadarya region'],
            'navoi'           => ['Навоийская область', 'Navoiy viloyati', 'Navoi region'],
            'namangan'        => ['Наманганская область', 'Namangan viloyati', 'Namangan region'],
            'samarkand'       => ['Самаркандская область', 'Samarqand viloyati', 'Samarkand region'],
            'surkhandarya'    => ['Сурхандарьинская область', 'Surxondaryo viloyati', 'Surkhandarya region'],
            'syrdarya'        => ['Сырдарьинская область', 'Sirdaryo viloyati', 'Syrdarya region'],
            'tashkent-region' => ['Ташкентская область', 'Toshkent viloyati', 'Tashkent region'],
            'fergana'         => ['Ферганская область', "Farg'ona viloyati", 'Fergana region'],
            'khorezm'         => ['Хорезмская область', 'Xorazm viloyati', 'Khorezm region'],
        ],
        'industry' => [
            'construction'  => ['Строительство', 'Qurilish', 'Construction'],
            'it'            => ['IT и связь', 'IT va aloqa', 'IT and telecom'],
            'medicine'      => ['Медицина и фармацевтика', 'Tibbiyot va farmatsevtika', 'Healthcare and pharma'],
            'manufacturing' => ['Производство', 'Ishlab chiqarish', 'Manufacturing'],
            'trade'         => ['Оптовая торговля', 'Ulgurji savdo', 'Wholesale trade'],
            'food'          => ['Продукты питания', 'Oziq-ovqat mahsulotlari', 'Food products'],
            'energy'        => ['Энергетика', 'Energetika', 'Energy'],
            'transport'     => ['Транспорт и логистика', 'Transport va logistika', 'Transport and logistics'],
            'education'     => ['Образование', "Ta'lim", 'Education'],
            'consulting'    => ['Консалтинг и юридические услуги', 'Konsalting va yuridik xizmatlar', 'Consulting and legal services'],
            'agriculture'   => ['Сельское хозяйство', "Qishloq xo'jaligi", 'Agriculture'],
            'furniture'     => ['Мебель и офисное оборудование', 'Mebel va ofis jihozlari', 'Furniture and office equipment'],
            'services'      => ['Услуги', 'Xizmatlar', 'Services'],
        ],
        'specialization' => [
            'procurement-specialist' => ['Специалист по закупкам', "Xaridlar bo'yicha mutaxassis", 'Procurement specialist'],
            'broker'                 => ['Брокер', 'Broker', 'Broker'],
            'lawyer'                 => ['Юрист', 'Yurist', 'Lawyer'],
            'expert'                 => ['Эксперт', 'Ekspert', 'Expert'],
            'teacher'                => ['Преподаватель', "O'qituvchi", 'Trainer'],
            'tender-academy'         => ['Выпускник Tender Academy', 'Tender Academy bitiruvchisi', 'Tender Academy graduate'],
        ],
        'membership_type' => [
            'full'     => ['Действительный член', "Haqiqiy a'zo", 'Full member'],
            'resident' => ['Резидент', 'Rezident', 'Resident'],
            'expert'   => ['Эксперт', 'Ekspert', 'Expert member'],
            'customer' => ['Заказчик', 'Buyurtmachi', 'Procuring entity'],
            'free'     => ['Бесплатное членство', "Bepul a'zolik", 'Free membership'],
        ],
        'procurement_role' => [
            'supplier'   => ['Поставщик', 'Yetkazib beruvchi', 'Supplier'],
            'customer'   => ['Заказчик', 'Buyurtmachi', 'Customer'],
            'broker'     => ['Брокер', 'Broker', 'Broker'],
            'consulting' => ['Консалтинг', 'Konsalting', 'Consulting'],
        ],
        'platform' => [
            'uzex'        => ['УзРТСБ (uzex.uz)', 'UzRTSB (uzex.uz)', 'UZEX (uzex.uz)'],
            'xarid-uzex'  => ['xarid.uzex.uz', 'xarid.uzex.uz', 'xarid.uzex.uz'],
            'etender'     => ['etender.uzex.uz', 'etender.uzex.uz', 'etender.uzex.uz'],
            'hayot-birja' => ['Hayot Birja', 'Hayot Birja', 'Hayot Birja'],
            'cooperation' => ['cooperation.uz', 'cooperation.uz', 'cooperation.uz'],
        ],
        'partner_type' => [
            'government'    => ['Госорганы', 'Davlat organlari', 'Government bodies'],
            'platform'      => ['Торговые площадки и биржи', 'Savdo maydonchalari va birjalar', 'Trading platforms and exchanges'],
            'business'      => ['Бизнес-объединения', 'Biznes birlashmalari', 'Business associations'],
            'education'     => ['Вузы и учебные центры', "OTM va o'quv markazlari", 'Universities and training centres'],
            'international' => ['Международные организации', 'Xalqaro tashkilotlar', 'International organisations'],
            'company'       => ['Компании', 'Kompaniyalar', 'Companies'],
        ],
        'document_kind' => [
            'memorandum' => ['Меморандум', 'Memorandum', 'Memorandum'],
            'agreement'  => ['Соглашение', 'Kelishuv', 'Agreement'],
            'contract'   => ['Договор о сотрудничестве', 'Hamkorlik shartnomasi', 'Cooperation contract'],
        ],
        'person_certificate' => [
            'tender-academy' => ['Tender Academy', 'Tender Academy', 'Tender Academy'],
            'cips'           => ['CIPS', 'CIPS', 'CIPS'],
            'broker-license' => ['Лицензия брокера', 'Broker litsenziyasi', 'Broker licence'],
        ],
        'employees' => [
            '1-10'     => ['1–10', '1–10', '1–10'],
            '11-50'    => ['11–50', '11–50', '11–50'],
            '51-250'   => ['51–250', '51–250', '51–250'],
            '251-1000' => ['251–1000', '251–1000', '251–1000'],
            '1000+'    => ['более 1000', "1000 dan ko'p", '1000+'],
        ],
    ];

    public function run(): void
    {
        foreach (self::DATA as $kind => $items) {
            $i = 0;
            foreach ($items as $code => [$ru, $uz, $en]) {
                Dictionary::firstOrCreate(
                    ['kind' => $kind, 'code' => $code],
                    ['name' => compact('ru', 'uz', 'en'), 'sort_order' => ++$i, 'is_active' => true],
                );
            }
        }
    }
}
