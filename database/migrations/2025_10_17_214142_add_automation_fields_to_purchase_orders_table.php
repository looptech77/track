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
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->boolean('is_automated')->default(false)->after('terms_conditions');
            $table->json('automation_trigger')->nullable()->after('is_automated'); // Store what triggered the automation
            $table->date('sent_date')->nullable()->after('automation_trigger');
            $table->date('confirmed_date')->nullable()->after('sent_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn([
                'is_automated',
                'automation_trigger',
                'sent_date',
                'confirmed_date'
            ]);
        });
    }
};
