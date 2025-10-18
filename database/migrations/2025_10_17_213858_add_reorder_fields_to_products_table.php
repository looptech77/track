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
            $table->integer('reorder_point')->default(10)->after('stock_quantity');
            $table->integer('reorder_quantity')->default(50)->after('reorder_point');
            $table->boolean('auto_reorder')->default(false)->after('reorder_quantity');
            $table->decimal('lead_time_days', 5, 2)->default(7.00)->after('auto_reorder');
            $table->decimal('safety_stock', 8, 2)->default(0)->after('lead_time_days');
            $table->decimal('average_daily_sales', 8, 4)->default(0)->after('safety_stock');
            $table->timestamp('last_reorder_check')->nullable()->after('average_daily_sales');
            $table->json('demand_forecast')->nullable()->after('last_reorder_check');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'reorder_point',
                'reorder_quantity', 
                'auto_reorder',
                'lead_time_days',
                'safety_stock',
                'average_daily_sales',
                'last_reorder_check',
                'demand_forecast'
            ]);
        });
    }
};
