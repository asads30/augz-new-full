<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «Мероприятия и вебинары»: события с записью участников.
 * Тексты — JSON {ru, uz, en}. Время хранится в UTC, на сайте показывается по Ташкенту.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->json('title');
            $t->json('summary')->nullable();          // коротко для карточки
            $t->json('description')->nullable();      // полный текст, абзацы через пустую строку
            $t->string('type', 20)->default('webinar'); // webinar|seminar|training|forum|meeting
            $t->string('format', 10)->default('online'); // online|offline|hybrid
            $t->timestamp('starts_at');
            $t->timestamp('ends_at')->nullable();
            $t->json('location')->nullable();         // место/адрес для очных
            $t->string('online_url', 500)->nullable(); // ссылка на трансляцию — только записавшимся
            $t->string('recording_url', 500)->nullable(); // запись прошедшего вебинара — публично
            $t->string('image', 500)->nullable();
            $t->json('speakers')->nullable();         // [{name, role: {ru,uz,en}}]
            $t->unsignedInteger('price')->nullable(); // сум; null/0 — бесплатно
            $t->unsignedInteger('capacity')->nullable(); // null — без ограничения
            $t->boolean('registration_enabled')->default(true);
            $t->timestamp('registration_deadline')->nullable(); // null — до начала
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['is_active', 'starts_at']);
        });

        Schema::create('event_registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('phone', 20);
            $t->string('email', 190)->nullable();
            $t->string('organization', 190)->nullable();
            $t->string('locale', 2)->default('ru');
            $t->string('status', 12)->default('new'); // new|confirmed|attended|cancelled
            $t->timestamp('consent_at');
            $t->timestamps();
            $t->unique(['event_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('events');
    }
};
