<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Акции магазина: цена до скидки и пояснение («Комплект …», «Опт от 10 шт.», «PDF к печатной»). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_order_items', function (Blueprint $table) {
            $table->unsignedInteger('price_original')->nullable()->after('price');
            $table->string('discount_note')->nullable()->after('price_original');
        });
    }

    public function down(): void
    {
        Schema::table('shop_order_items', function (Blueprint $table) {
            $table->dropColumn(['price_original', 'discount_note']);
        });
    }
};
