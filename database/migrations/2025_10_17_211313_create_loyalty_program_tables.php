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
        // Loyalty Tiers Table
        Schema::create('loyalty_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('min_spending', 10, 2)->default(0);
            $table->decimal('points_multiplier', 3, 2)->default(1.00);
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->json('benefits')->nullable();
            $table->string('color', 7)->default('#007bff');
            $table->string('icon')->default('bi-star');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Customer Loyalty Accounts Table
        Schema::create('customer_loyalty_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('loyalty_tier_id')->constrained()->onDelete('restrict');
            $table->string('loyalty_card_number')->unique();
            $table->integer('points_balance')->default(0);
            $table->integer('lifetime_points')->default(0);
            $table->decimal('lifetime_spending', 12, 2)->default(0);
            $table->decimal('current_tier_spending', 12, 2)->default(0);
            $table->date('tier_achieved_date')->nullable();
            $table->date('last_activity_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['customer_id', 'is_active']);
            $table->index('loyalty_card_number');
        });

        // Loyalty Points Transactions Table
        Schema::create('loyalty_points_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_loyalty_account_id')->constrained()->onDelete('cascade');
            $table->foreignId('sale_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('type', ['earned', 'redeemed', 'expired', 'adjusted', 'bonus']);
            $table->integer('points');
            $table->decimal('transaction_amount', 10, 2)->nullable();
            $table->string('description');
            $table->json('metadata')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            
            $table->index(['customer_loyalty_account_id', 'type']);
            $table->index('sale_id');
        });

        // Loyalty Rewards Table
        Schema::create('loyalty_rewards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['discount_percentage', 'discount_fixed', 'free_product', 'free_shipping', 'bonus_points']);
            $table->json('reward_data'); // Stores reward-specific data
            $table->integer('points_required');
            $table->integer('usage_limit_per_customer')->nullable();
            $table->integer('total_usage_limit')->nullable();
            $table->integer('times_used')->default(0);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->json('applicable_tiers')->nullable(); // Which tiers can use this reward
            $table->json('applicable_products')->nullable(); // Specific products if applicable
            $table->json('applicable_categories')->nullable(); // Specific categories if applicable
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->index(['is_active', 'valid_from', 'valid_until']);
        });

        // Loyalty Reward Redemptions Table
        Schema::create('loyalty_reward_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_loyalty_account_id')->constrained()->onDelete('cascade');
            $table->foreignId('loyalty_reward_id')->constrained()->onDelete('restrict');
            $table->foreignId('sale_id')->nullable()->constrained()->onDelete('set null');
            $table->integer('points_redeemed');
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->json('redemption_data')->nullable();
            $table->enum('status', ['pending', 'applied', 'cancelled'])->default('pending');
            $table->timestamp('redeemed_at');
            $table->timestamps();
            
            $table->index(['customer_loyalty_account_id', 'status']);
            $table->index('sale_id');
        });

        // Loyalty Promotions Table
        Schema::create('loyalty_promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['bonus_points', 'tier_upgrade', 'special_discount', 'double_points']);
            $table->json('promotion_rules'); // Conditions for the promotion
            $table->json('promotion_rewards'); // What the customer gets
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('usage_limit')->nullable();
            $table->integer('times_used')->default(0);
            $table->json('applicable_tiers')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['is_active', 'start_date', 'end_date']);
        });

        // Add loyalty fields to existing customers table
        Schema::table('customers', function (Blueprint $table) {
            $table->date('birthday')->nullable()->after('phone');
            $table->enum('preferred_contact', ['email', 'sms', 'phone'])->default('email')->after('birthday');
            $table->json('preferences')->nullable()->after('preferred_contact');
            $table->boolean('loyalty_opt_in')->default(true)->after('preferences');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['birthday', 'preferred_contact', 'preferences', 'loyalty_opt_in']);
        });

        Schema::dropIfExists('loyalty_promotions');
        Schema::dropIfExists('loyalty_reward_redemptions');
        Schema::dropIfExists('loyalty_rewards');
        Schema::dropIfExists('loyalty_points_transactions');
        Schema::dropIfExists('customer_loyalty_accounts');
        Schema::dropIfExists('loyalty_tiers');
    }
};
