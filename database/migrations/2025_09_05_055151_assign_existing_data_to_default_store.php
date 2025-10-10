<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Get the default store ID
        $defaultStore = DB::table('stores')->where('is_default', true)->first();
        
        if ($defaultStore) {
            $defaultStoreId = $defaultStore->id;
            
            // Assign all existing data to the default store
            DB::table('users')->whereNull('store_id')->update(['store_id' => $defaultStoreId]);
            DB::table('products')->whereNull('store_id')->update(['store_id' => $defaultStoreId]);
            DB::table('categories')->whereNull('store_id')->update(['store_id' => $defaultStoreId]);
            DB::table('customers')->whereNull('store_id')->update(['store_id' => $defaultStoreId]);
            DB::table('sales')->whereNull('store_id')->update(['store_id' => $defaultStoreId]);
            DB::table('suppliers')->whereNull('store_id')->update(['store_id' => $defaultStoreId]);
            DB::table('stock_ins')->whereNull('store_id')->update(['store_id' => $defaultStoreId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Set all store_id fields back to null
        DB::table('users')->update(['store_id' => null]);
        DB::table('products')->update(['store_id' => null]);
        DB::table('categories')->update(['store_id' => null]);
        DB::table('customers')->update(['store_id' => null]);
        DB::table('sales')->update(['store_id' => null]);
        DB::table('suppliers')->update(['store_id' => null]);
        DB::table('stock_ins')->update(['store_id' => null]);
    }
};
