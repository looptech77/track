<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Only add new columns since barcode already exists
            $table->enum('barcode_type', ['CODE128', 'EAN13', 'UPC', 'CODE39'])->default('CODE128')->after('barcode');
            $table->boolean('auto_generate_barcode')->default(true)->after('barcode_type');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['barcode_type', 'auto_generate_barcode']);
        });
    }
};