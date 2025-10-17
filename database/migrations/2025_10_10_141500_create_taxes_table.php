<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('rate', 8, 4); // Supports up to 9999.9999%
            $table->enum('type', ['percentage', 'fixed'])->default('percentage');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_inclusive')->default(false);
            $table->text('description')->nullable();
            $table->json('applies_to')->nullable(); // ['all', 'products', 'services', 'shipping']
            $table->timestamps();

            $table->index(['is_active', 'name']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taxes');
    }
};