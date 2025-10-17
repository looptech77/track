<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product-Tax relationship
        Schema::create('product_taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('tax_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->unique(['product_id', 'tax_id']);
        });

        // Category-Tax relationship
        Schema::create('category_taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->onDelete('cascade');
            $table->foreignId('tax_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->unique(['category_id', 'tax_id']);
        });

        // Sale Item Tax Details (for historical tax records)
        Schema::create('sale_item_taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_item_id')->constrained()->onDelete('cascade');
            $table->foreignId('tax_id')->constrained()->onDelete('cascade');
            $table->string('tax_name'); // Store name for historical purposes
            $table->decimal('tax_rate', 8, 4); // Store rate for historical purposes
            $table->enum('tax_type', ['percentage', 'fixed']);
            $table->decimal('tax_amount', 10, 2);
            $table->boolean('is_inclusive');
            $table->timestamps();

            $table->index(['sale_item_id', 'tax_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_item_taxes');
        Schema::dropIfExists('category_taxes');
        Schema::dropIfExists('product_taxes');
    }
};