<?php

namespace Database\Seeders\Data;

/**
 * Блок «Частые вопросы» на главной (pages.home → content.faq). Редактируется в админке:
 * Страницы → Главная → «Вопросы и ответы». Ответы собраны по текстам сайта (членство, тарифы,
 * портал жалоб, услуги, контакты) — заказчику нужно проверить их перед публикацией.
 *
 * В ответах можно писать {phone}, {email}, {telegram}: сайт подставит значения из «Настроек».
 */
class HomeFaq
{
    public static function content(): array
    {
        return [
            'label'   => ['ru' => 'Вопросы и ответы', 'uz' => 'Savol-javob', 'en' => 'Q&A'],
            'heading' => ['ru' => 'Частые вопросы об АУГЗ', 'uz' => "DXIU haqida ko'p beriladigan savollar", 'en' => 'Frequently asked questions about AUGZ'],
            'items'   => [
                [
                    'q' => ['ru' => 'Что такое АУГЗ?', 'uz' => 'DXIU nima?', 'en' => 'What is AUGZ?'],
                    'a' => [
                        'ru' => 'Ассоциация участников государственных закупок Узбекистана (ННО «Davlat Xaridlari Ishtirokchilari Uyushmasi», DXIU) объединяет компании и специалистов, работающих в сфере государственных и корпоративных закупок. Мы защищаем интересы участников, проводим обучение, налаживаем диалог бизнеса и государства и разрабатываем стандарты прозрачных и конкурентных закупок.',
                        'uz' => "O'zbekiston davlat xaridlari ishtirokchilari uyushmasi (DXIU) davlat va korporativ xaridlar sohasida ishlaydigan kompaniyalar va mutaxassislarni birlashtiradi. Biz ishtirokchilar manfaatlarini himoya qilamiz, ta'lim beramiz, biznes va davlat o'rtasida muloqotni yo'lga qo'yamiz hamda shaffof va raqobatbardosh xaridlar standartlarini ishlab chiqamiz.",
                        'en' => 'The Association of Public Procurement Participants of Uzbekistan (NGO “Davlat Xaridlari Ishtirokchilari Uyushmasi”, DXIU) brings together companies and professionals working in public and corporate procurement. We protect participants’ interests, provide training, build dialogue between business and government, and develop standards for transparent and competitive procurement.',
                    ],
                    'link' => '/about',
                ],
                [
                    'q' => ['ru' => 'Кто может вступить в ассоциацию?', 'uz' => "Uyushmaga kim a'zo bo'lishi mumkin?", 'en' => 'Who can join the association?'],
                    'a' => [
                        'ru' => 'Юридические лица — ООО, АО, ГУП и другие организации, участвующие в госзакупках; физические лица — специалисты и эксперты по закупкам; индивидуальные предприниматели и самозанятые консультанты; иностранные компании, работающие на рынке Узбекистана.',
                        'uz' => "Yuridik shaxslar — MChJ, AJ, DUK va davlat xaridlarida qatnashadigan boshqa tashkilotlar; jismoniy shaxslar — xaridlar bo'yicha mutaxassis va ekspertlar; yakka tartibdagi tadbirkorlar va mustaqil ishlovchi maslahatchilar; O'zbekiston bozorida ishlaydigan xorijiy kompaniyalar.",
                        'en' => 'Legal entities — LLCs, JSCs, state unitary enterprises and other organizations taking part in public procurement; individuals — procurement specialists and experts; sole traders and self-employed consultants; foreign companies operating in the Uzbek market.',
                    ],
                    'link' => '/membership',
                ],
                [
                    'q' => ['ru' => 'Сколько стоит членство?', 'uz' => "A'zolik qancha turadi?", 'en' => 'How much does membership cost?'],
                    'a' => [
                        'ru' => 'Есть три тарифа. «Базовый» — бесплатно: новости ассоциации, открытые мероприятия и базовая информация о тендерах. «Профессиональный» — 1 200 000 сум в год: закрытая аналитика рынка, тендерные уведомления, скидка на обучение и сертификат члена АУГЗ. «Корпоративный» — условия обсуждаются индивидуально: персональный менеджер и корпоративное обучение команды.',
                        'uz' => "Uchta tarif bor. «Asosiy» — bepul: uyushma yangiliklari, ochiq tadbirlar va tenderlar haqida asosiy ma'lumot. «Professional» — yiliga 1 200 000 so'm: yopiq bozor tahlili, tender bildirishnomalari, ta'limga chegirma va DXIU a'zosi sertifikati. «Korporativ» — shartlar individual kelishiladi: shaxsiy menejer va jamoa uchun korporativ ta'lim.",
                        'en' => 'There are three plans. Basic is free: association news, open events and basic tender information. Professional costs UZS 1,200,000 per year: closed market analytics, tender notifications, a training discount and an AUGZ member certificate. Corporate terms are agreed individually and include a personal manager and corporate team training.',
                    ],
                    'link' => '/membership',
                ],
                [
                    'q' => ['ru' => 'Как вступить в АУГЗ?', 'uz' => "DXIUga qanday a'zo bo'lish mumkin?", 'en' => 'How do I join AUGZ?'],
                    'a' => [
                        'ru' => 'Заполните заявку на странице «Членство»: имя, телефон, email, организация и тариф. Менеджер свяжется с вами в течение 24 часов, ответит на вопросы и расскажет о следующих шагах. Консультация до подачи официальной заявки бесплатна.',
                        'uz' => "«A'zolik» sahifasida ariza to'ldiring: ism, telefon, email, tashkilot va tarif. Menejer 24 soat ichida siz bilan bog'lanadi, savollarga javob beradi va keyingi qadamlarni tushuntiradi. Rasmiy ariza topshirishdan oldingi maslahat bepul.",
                        'en' => 'Fill in the application on the Membership page: name, phone, email, organization and plan. A manager will contact you within 24 hours, answer your questions and explain the next steps. Consultation before the formal application is free.',
                    ],
                    'link' => '/membership#form',
                ],
                [
                    'q' => ['ru' => 'Как подать жалобу на нарушение в госзакупках?', 'uz' => "Davlat xaridlaridagi qoidabuzarlik ustidan qanday shikoyat berish mumkin?", 'en' => 'How do I report a violation in public procurement?'],
                    'a' => [
                        'ru' => 'Откройте страницу «Подать жалобу», опишите нарушение, укажите организацию и номер тендера и приложите документы: до 5 файлов PDF, DOC, JPG или PNG, каждый до 10 МБ. Жалобу можно подать анонимно. Обращения рассматриваются в течение 10 рабочих дней.',
                        'uz' => "«Shikoyat berish» sahifasini oching, qoidabuzarlikni tasvirlang, tashkilot va tender raqamini ko'rsating hamda hujjatlarni ilova qiling: 5 tagacha PDF, DOC, JPG yoki PNG fayl, har biri 10 MB gacha. Shikoyatni anonim yuborish mumkin. Murojaatlar 10 ish kuni ichida ko'rib chiqiladi.",
                        'en' => 'Open the “File a complaint” page, describe the violation, name the organization and the tender number, and attach documents: up to 5 PDF, DOC, JPG or PNG files of up to 10 MB each. You can submit anonymously. Complaints are reviewed within 10 business days.',
                    ],
                    'link' => '/report',
                ],
                [
                    'q' => ['ru' => 'Как узнать статус моей жалобы?', 'uz' => 'Shikoyatim holatini qanday bilsam bo\'ladi?', 'en' => 'How can I check the status of my complaint?'],
                    'a' => [
                        'ru' => 'Сразу после подачи вы получите трек-код вида DXU-2026-05-4821; если вы указали email, код придёт и туда. Введите его на странице «Подать жалобу» во вкладке «Отследить статус» — там видно этап: принята, анализ, на рассмотрении, ответ готовится или завершено.',
                        'uz' => "Topshirgandan so'ng darhol DXU-2026-05-4821 ko'rinishidagi kuzatuv kodini olasiz; email ko'rsatgan bo'lsangiz, kod unga ham yuboriladi. Uni «Shikoyat berish» sahifasidagi «Holat kuzatish» bo'limiga kiriting — murojaat qaysi bosqichda ekanini ko'rasiz.",
                        'en' => 'Right after submitting you get a tracking code like DXU-2026-05-4821; if you entered an email, the code is sent there too. Enter it on the “File a complaint” page under “Track status” to see the stage: received, analysis, under review, response in preparation or completed.',
                    ],
                    'link' => '/report',
                ],
                [
                    'q' => ['ru' => 'Какие услуги оказывает ассоциация?', 'uz' => "Uyushma qanday xizmatlar ko'rsatadi?", 'en' => 'What services does the association offer?'],
                    'a' => [
                        'ru' => 'Консалтинг: тендерная стратегия, подготовка тендерной документации, правовой консалтинг и обжалование, аудит закупочных процедур. А также сопровождение участия в тендерах, аналитика рынка закупок, корпоративное обучение и цифровые продукты, в том числе агрегатор тендеров TenderZone.',
                        'uz' => "Konsalting: tender strategiyasi, tender hujjatlarini tayyorlash, huquqiy maslahat va shikoyat qilish, xarid tartib-taomillari auditi. Shuningdek, tenderlarda ishtirok etishni kuzatib borish, xaridlar bozori tahlili, korporativ ta'lim va raqamli mahsulotlar, jumladan TenderZone tenderlar agregatori.",
                        'en' => 'Consulting: tender strategy, preparation of tender documents, legal advice and appeals, and procurement procedure audits. Also support for tender participation, procurement market analytics, corporate training and digital products, including the TenderZone tender aggregator.',
                    ],
                    'link' => '/services',
                ],
                [
                    'q' => ['ru' => 'Как связаться с ассоциацией?', 'uz' => "Uyushma bilan qanday bog'lanish mumkin?", 'en' => 'How can I contact the association?'],
                    'a' => [
                        'ru' => 'Телефон {phone}, email {email}, Telegram {telegram}. Мы работаем с понедельника по пятницу, с 9:00 до 18:00.',
                        'uz' => "Telefon {phone}, email {email}, Telegram {telegram}. Dushanbadan jumagacha, 9:00 dan 18:00 gacha ishlaymiz.",
                        'en' => 'Phone {phone}, email {email}, Telegram {telegram}. We work Monday to Friday, 9:00 to 18:00.',
                    ],
                    'link' => '/contacts',
                ],
            ],
        ];
    }
}
