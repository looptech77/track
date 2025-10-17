<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add currency support to sales table
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('currency_id')->nullable()->after('payment_method')->constrained()->onDelete('set null');
            $table->decimal('exchange_rate', 12, 6)->nullable()->after('currency_id');
        });

        // Add currency support to purchase_orders table
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('currency_id')->nullable()->after('total_amount')->constrained()->onDelete('set null');
            $table->decimal('exchange_rate', 12, 6)->nullable()->after('currency_id');
        });

        // Add currency support to products table for multi-currency pricing
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('currency_id')->nullable()->after('cost')->constrained()->onDelete('set null');
        });

        // Add user preference for default currency
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('preferred_currency_id')->nullable()->after('store_id')->constrained('currencies')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['preferred_currency_id']);
            $table->dropColumn('preferred_currency_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['currency_id']);
            $table->dropColumn('currency_id');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['currency_id']);
            $table->dropColumn(['currency_id', 'exchange_rate']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['currency_id']);
            $table->dropColumn(['currency_id', 'exchange_rate']);
        });
    }
};