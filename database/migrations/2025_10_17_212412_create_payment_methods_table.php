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
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Cash, Credit Card, Debit Card, PayPal, etc.
            $table->string('type'); // cash, card, digital_wallet, bank_transfer
            $table->string('icon')->nullable(); // Icon class for UI
            $table->string('color')->default('#007bff'); // Color for UI
            $table->boolean('is_active')->default(true);
            $table->boolean('requires_reference')->default(false); // For card/digital payments
            $table->decimal('processing_fee_percentage', 5, 2)->default(0); // Processing fee %
            $table->decimal('processing_fee_fixed', 10, 2)->default(0); // Fixed processing fee
            $table->json('settings')->nullable(); // Gateway-specific settings
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
