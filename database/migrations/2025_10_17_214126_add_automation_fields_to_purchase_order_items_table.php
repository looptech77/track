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
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->string('product_name')->after('product_id'); // Store name at time of order
            $table->string('product_sku')->nullable()->after('product_name');
            $table->enum('status', ['pending', 'partial', 'received', 'cancelled'])->default('pending')->after('notes');
            $table->json('automation_reason')->nullable()->after('status'); // Why this item was auto-ordered
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->dropColumn([
                'product_name',
                'product_sku',
                'status',
                'automation_reason'
            ]);
        });
    }
};
