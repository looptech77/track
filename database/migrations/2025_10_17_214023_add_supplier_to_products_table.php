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
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('primary_supplier_id')->nullable()->after('demand_forecast')->constrained('suppliers');
            $table->decimal('supplier_cost', 8, 2)->nullable()->after('primary_supplier_id');
            $table->string('supplier_sku')->nullable()->after('supplier_cost');
            $table->integer('minimum_order_quantity')->default(1)->after('supplier_sku');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['primary_supplier_id']);
            $table->dropColumn([
                'primary_supplier_id',
                'supplier_cost',
                'supplier_sku',
                'minimum_order_quantity'
            ]);
        });
    }
};
