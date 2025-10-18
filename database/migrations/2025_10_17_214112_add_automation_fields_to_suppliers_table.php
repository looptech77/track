<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->decimal('default_lead_time_days', 5, 2)->default(7.00)->after('notes');
            $table->decimal('minimum_order_amount', 10, 2)->default(0)->after('default_lead_time_days');
            $table->text('payment_terms')->nullable()->after('minimum_order_amount');
            $table->json('preferred_categories')->nullable()->after('payment_terms');
            $table->boolean('auto_order_enabled')->default(false)->after('preferred_categories');
            $table->enum('status', ['active', 'inactive'])->default('active')->after('auto_order_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn([
                'default_lead_time_days',
                'minimum_order_amount',
                'payment_terms',
                'preferred_categories',
                'auto_order_enabled',
                'status'
            ]);
        });
    }
};
