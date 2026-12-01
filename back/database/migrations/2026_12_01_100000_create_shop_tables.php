<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Магазин (/shop): товары, варианты, заказы, оплата Click/Payme, PDF, Telegram-бот.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Роли: admin — всё, manager — только заказы магазина
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('admin')->after('password');
            $table->bigInteger('tg_user_id')->nullable()->unique()->after('role');
        });

        Schema::create('shop_products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('kind', 20);                 // book | apparel | merch
            $table->string('title');                    // RU
            $table->text('description')->nullable();    // RU
            $table->jsonb('translations')->default('{}'); // {uz:{title,description}, en:{...}}
            $table->jsonb('images')->default('[]');     // публичные URL фото, до 4
            $table->boolean('in_stock')->default(true);
            $table->boolean('is_visible')->default(true);
            $table->string('ikpu', 32)->default('');    // ИКПУ (MXIK) для фискального чека
            $table->string('package_code', 32)->default('');
            $table->unsignedSmallInteger('vat_percent')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shop_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->string('format', 20);               // print | digital | size | design | default
            $table->string('language', 5)->nullable();  // ru | uz — язык издания книги
            $table->string('label')->default('');       // размер или название дизайна
            $table->jsonb('label_translations')->default('{}');
            $table->unsignedInteger('price');           // сум
            $table->boolean('in_stock')->default(true);
            $table->string('pdf_path')->nullable();     // приватный путь (только digital)
            $table->string('image')->nullable();        // своё фото варианта (обложка UZ и т.п.)
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();      // случайный — для страницы оплаты и бота
            $table->string('status', 30)->default('unpaid')->index();
            $table->string('phone', 20)->index();
            $table->string('locale', 5)->default('ru');
            $table->unsignedBigInteger('total');
            $table->boolean('has_physical');
            $table->boolean('has_digital');
            $table->string('provider', 10)->nullable(); // click | payme
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at');
            $table->string('source', 20)->default('site');

            $table->string('delivery_method', 20)->nullable(); // tashkent | region | pickup
            $table->string('region')->nullable();
            $table->text('address')->nullable();
            $table->text('address_note')->nullable();
            $table->double('lat')->nullable();
            $table->double('lng')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('recipient_phone', 20)->nullable();
            $table->timestamp('delivery_data_at')->nullable();

            $table->bigInteger('tg_chat_id')->nullable();
            $table->string('tg_username')->nullable();
            $table->string('bot_locale', 5)->nullable();

            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ship_service')->nullable();
            $table->string('ship_tariff')->nullable();
            $table->string('tracking')->nullable();

            $table->jsonb('utm')->nullable();
            $table->string('referrer', 500)->nullable();
            $table->text('comment')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->string('refund_mode', 20)->nullable();
            $table->timestamp('missing_data_alert_at')->nullable();
            $table->bigInteger('group_message_id')->nullable();
            $table->timestamps();
        });

        Schema::create('shop_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('shop_variants');
            $table->string('title');
            $table->string('variant_label')->default('');
            $table->boolean('is_digital');
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('qty');
            $table->string('ikpu', 32)->default('');
            $table->string('package_code', 32)->default('');
            $table->unsignedSmallInteger('vat_percent')->default(0);
        });

        Schema::create('shop_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('actor');
            $table->string('action', 40);
            $table->jsonb('data')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('shop_click_transactions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('click_trans_id')->unique();
            $table->bigInteger('click_paydoc_id')->nullable();
            $table->foreignId('order_id')->constrained('shop_orders');
            $table->unsignedBigInteger('amount');
            $table->smallInteger('state')->default(0); // 0 prepared, 1 completed, -1 cancelled
            $table->timestamps();
        });

        Schema::create('shop_payme_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('payme_id', 64)->unique();
            $table->foreignId('order_id')->constrained('shop_orders');
            $table->unsignedBigInteger('amount');      // тийины
            $table->smallInteger('state');             // 1, 2, -1, -2
            $table->bigInteger('payme_time');
            $table->bigInteger('create_time');
            $table->bigInteger('perform_time')->default(0);
            $table->bigInteger('cancel_time')->default(0);
            $table->smallInteger('reason')->nullable();
        });

        Schema::create('shop_payment_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->jsonb('request');
            $table->jsonb('response')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('shop_download_links', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('shop_variants');
            $table->string('title');
            $table->timestamp('expires_at');
            $table->unsignedSmallInteger('max_downloads');
            $table->unsignedSmallInteger('downloads')->default(0);
            $table->boolean('revoked')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('shop_callback_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20);
            $table->jsonb('utm')->nullable();
            $table->string('referrer', 500)->nullable();
            $table->boolean('handled')->default(false);
            $table->timestamps();
        });

        Schema::create('shop_bot_sessions', function (Blueprint $table) {
            $table->bigInteger('chat_id')->primary();
            $table->string('locale', 5)->default('ru');
            $table->string('state', 20)->default('idle');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->jsonb('data')->default('{}');
            $table->timestamps();
        });

        // сообщение в группе менеджеров ↔ чат клиента (для ответов); client_chat_id=0 — запрос трек-номера
        Schema::create('shop_relay_messages', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('group_message_id')->unique();
            $table->bigInteger('client_chat_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach ([
            'shop_relay_messages', 'shop_bot_sessions', 'shop_callback_requests', 'shop_download_links',
            'shop_payment_logs', 'shop_payme_transactions', 'shop_click_transactions', 'shop_order_events',
            'shop_order_items', 'shop_orders', 'shop_variants', 'shop_products',
        ] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'tg_user_id']);
        });
    }
};
