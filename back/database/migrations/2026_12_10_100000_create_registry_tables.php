<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Реестр членов ассоциации и партнёров (ТЗ «Реестр членов ассоциации на dxu.uz»).
 *
 * registry_members — юрлица (type=company) и физлица (type=person) в одной таблице:
 * у них общий номер свидетельства, статусы, сроки, проверка и история.
 * Переводимые поля — JSON {ru, uz, en}.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Справочники: регионы, отрасли, специализации физлиц, типы членства, роли в закупках,
        // площадки, типы партнёров, виды документов, сертификаты физлиц.
        Schema::create('registry_dictionaries', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 32);
            $t->string('code', 64);
            $t->json('name');
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['kind', 'code']);
        });

        Schema::create('registry_members', function (Blueprint $t) {
            $t->id();
            $t->string('type', 16);                       // company | person
            $t->string('slug', 160)->unique();
            $t->string('certificate_number', 32)->unique(); // DXU-2026-0153
            $t->string('status', 16)->default('draft');   // active | expired | suspended | excluded | draft
            $t->text('status_reason')->nullable();         // только админка
            $t->string('membership_type', 64)->nullable(); // код справочника membership_type
            $t->date('joined_at')->nullable();
            $t->date('expires_at')->nullable();
            $t->boolean('council_member')->default(false);

            // общее
            $t->json('name');                              // юрлицо: полное название; физлицо: ФИО
            $t->string('image')->nullable();               // логотип / фото (URL основного файла)
            $t->string('region', 64)->nullable();          // код справочника region
            $t->json('description')->nullable();           // юрлицо — до 1000, физлицо «о себе» — до 500
            $t->json('certificates')->nullable();          // [{name, number, issuer, year, valid_until}]
            $t->json('contacts')->nullable();              // {phone, email, website, telegram, linkedin}

            // юрлицо
            $t->json('short_name')->nullable();
            $t->string('legal_form', 64)->nullable();
            $t->string('inn', 9)->nullable()->index();
            $t->string('industry', 64)->nullable();        // основная
            $t->json('industries_extra')->nullable();      // до 3 дополнительных
            $t->string('okved', 64)->nullable();
            $t->string('legal_address')->nullable();
            $t->smallInteger('founded_year')->nullable();
            $t->string('employees', 16)->nullable();       // диапазон: 1-10, 11-50, …
            $t->string('head_name')->nullable();
            $t->string('head_position')->nullable();
            $t->boolean('head_public')->default(false);
            $t->json('products')->nullable();              // теги товаров и услуг
            $t->json('procurement_roles')->nullable();     // supplier | customer | broker | consulting
            $t->json('platforms')->nullable();             // коды справочника platform

            // физлицо
            $t->string('specialization', 64)->nullable();
            $t->string('workplace')->nullable();
            $t->string('position')->nullable();
            $t->foreignId('workplace_member_id')->nullable()->constrained('registry_members')->nullOnDelete();
            $t->smallInteger('experience_years')->nullable();
            $t->text('pinfl')->nullable();                 // зашифровано (cast encrypted)
            $t->string('pinfl_hash', 64)->nullable()->index(); // для поиска дублей без расшифровки
            $t->text('personal_phone')->nullable();        // зашифровано

            // согласие на публикацию / обработку ПД
            $t->string('consent_file')->nullable();        // приватный диск
            $t->date('consent_date')->nullable();
            $t->json('consent_fields')->nullable();        // физлицо: photo, workplace, contacts
            $t->boolean('consent_indexing')->default(false);

            // служебное (никогда не публикуется)
            $t->json('contact_person')->nullable();        // {name, phone, email}
            $t->json('fees')->nullable();                  // [{date, amount, period}]
            $t->string('contract')->nullable();
            $t->text('notes')->nullable();
            $t->date('reminded_30_at')->nullable();
            $t->date('reminded_7_at')->nullable();

            $t->timestamps();
            $t->index(['type', 'status']);
        });

        Schema::create('registry_partners', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 160)->unique();
            $t->json('name');
            $t->string('logo')->nullable();
            $t->string('partner_type', 64)->nullable();    // код справочника partner_type
            $t->string('country', 64)->nullable();
            $t->json('about')->nullable();
            $t->string('website')->nullable();
            $t->boolean('is_published')->default(true);
            $t->boolean('show_on_home')->default(false);
            $t->integer('sort_order')->default(0);
            $t->json('responsible')->nullable();           // служебное: ответственные, контакты
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('registry_partner_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('partner_id')->constrained('registry_partners')->cascadeOnDelete();
            $t->string('kind', 64);                        // код справочника document_kind
            $t->string('number', 64)->nullable();
            $t->date('signed_at');
            $t->date('valid_until')->nullable();
            $t->json('subject');                           // о чём договорились, до 500 знаков
            $t->boolean('terminated')->default(false);     // «расторгнут»; «истёк» — по дате
            $t->string('photo')->nullable();
            $t->string('news_url')->nullable();
            $t->string('scan_path')->nullable();           // приватный диск
            $t->boolean('scan_public')->default(false);
            $t->date('reminded_at')->nullable();
            $t->timestamps();
        });

        // «Сообщить об ошибке в данных» и запросы физлиц на удаление своих данных
        Schema::create('registry_change_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->nullable()->constrained('registry_members')->nullOnDelete();
            $t->foreignId('partner_id')->nullable()->constrained('registry_partners')->nullOnDelete();
            $t->string('kind', 16)->default('error');      // error | removal
            $t->text('message');
            $t->string('contact');
            $t->string('status', 16)->default('new');      // new | accepted | rejected
            $t->text('admin_note')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // История изменений: кто, когда, что было и стало
        Schema::create('registry_history', function (Blueprint $t) {
            $t->id();
            $t->string('subject_type', 16);                // member | partner
            $t->unsignedBigInteger('subject_id');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 32);                      // created | updated | status | deleted
            $t->json('changes')->nullable();               // {field: [old, new]}
            $t->text('comment')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registry_history');
        Schema::dropIfExists('registry_change_requests');
        Schema::dropIfExists('registry_partner_documents');
        Schema::dropIfExists('registry_partners');
        Schema::dropIfExists('registry_members');
        Schema::dropIfExists('registry_dictionaries');
    }
};
