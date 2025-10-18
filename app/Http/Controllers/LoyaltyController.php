<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerLoyaltyAccount;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyPointsTransaction;
use App\Models\LoyaltyReward;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoyaltyController extends Controller
{
    /**
     * Display loyalty program overview
     */
    public function index()
    {
        $stats = [
            'total_members' => CustomerLoyaltyAccount::where('is_active', true)->count(),
            'total_points_issued' => LoyaltyPointsTransaction::where('type', 'earned')->sum('points'),
            'total_points_redeemed' => abs(LoyaltyPointsTransaction::where('type', 'redeemed')->sum('points')),
            'active_rewards' => LoyaltyReward::active()->count()
        ];

        $tiers = LoyaltyTier::active()->ordered()->get();
        
        $tierDistribution = CustomerLoyaltyAccount::select('loyalty_tier_id', DB::raw('count(*) as count'))
            ->with('loyaltyTier')
            ->where('is_active', true)
            ->groupBy('loyalty_tier_id')
            ->get();

        $recentTransactions = LoyaltyPointsTransaction::with(['customerLoyaltyAccount.customer'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('loyalty.index', compact('stats', 'tiers', 'tierDistribution', 'recentTransactions'));
    }

    /**
     * Display loyalty tiers management
     */
    public function tiers()
    {
        $tiers = LoyaltyTier::ordered()->get();
        return view('loyalty.tiers', compact('tiers'));
    }

    /**
     * Show customer loyalty details
     */
    public function customer($customerId)
    {
        $customer = Customer::findOrFail($customerId);
        $loyaltyAccount = $customer->loyaltyAccount;

        if (!$loyaltyAccount) {
            // Create loyalty account if it doesn't exist
            $bronzeTier = LoyaltyTier::where('slug', 'bronze')->first();
            $loyaltyAccount = CustomerLoyaltyAccount::create([
                'customer_id' => $customer->id,
                'loyalty_tier_id' => $bronzeTier->id,
                'is_active' => true
            ]);
        }

        $pointsHistory = $loyaltyAccount->pointsTransactions()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $availableRewards = $loyaltyAccount->getAvailableRewards();
        $expiringPoints = $loyaltyAccount->getExpiringPoints();

        return view('loyalty.customer', compact(
            'customer', 
            'loyaltyAccount', 
            'pointsHistory', 
            'availableRewards', 
            'expiringPoints'
        ));
    }

    /**
     * Search for customer by loyalty card number
     */
    public function searchByCard(Request $request)
    {
        $cardNumber = $request->input('card_number');
        
        $loyaltyAccount = CustomerLoyaltyAccount::with(['customer', 'loyaltyTier'])
            ->where('loyalty_card_number', $cardNumber)
            ->where('is_active', true)
            ->first();

        if (!$loyaltyAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Loyalty card not found'
            ]);
        }

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $loyaltyAccount->customer->id,
                'name' => $loyaltyAccount->customer->name,
                'email' => $loyaltyAccount->customer->email,
                'phone' => $loyaltyAccount->customer->phone,
                'loyalty_card_number' => $loyaltyAccount->loyalty_card_number,
                'points_balance' => $loyaltyAccount->points_balance,
                'tier' => [
                    'name' => $loyaltyAccount->loyaltyTier->name,
                    'color' => $loyaltyAccount->loyaltyTier->color,
                    'icon' => $loyaltyAccount->loyaltyTier->icon,
                    'discount_percentage' => $loyaltyAccount->loyaltyTier->discount_percentage
                ]
            ]
        ]);
    }

    /**
     * Add points manually (admin function)
     */
    public function addPoints(Request $request)
    {
        $request->validate([
            'customer_loyalty_account_id' => 'required|exists:customer_loyalty_accounts,id',
            'points' => 'required|integer|min:1',
            'description' => 'required|string|max:255'
        ]);

        $loyaltyAccount = CustomerLoyaltyAccount::findOrFail($request->customer_loyalty_account_id);
        
        $loyaltyAccount->addPoints(
            $request->points,
            $request->description,
            null,
            now()->addYear(),
            auth()->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'Points added successfully',
            'new_balance' => $loyaltyAccount->fresh()->points_balance
        ]);
    }

    /**
     * Process loyalty points for a sale
     */
    public function processSalePoints($saleId, $customerId, $amount)
    {
        $customer = Customer::find($customerId);
        if (!$customer || !$customer->loyalty_opt_in) {
            return null;
        }

        $loyaltyAccount = $customer->loyaltyAccount;
        if (!$loyaltyAccount) {
            // Create loyalty account
            $bronzeTier = LoyaltyTier::where('slug', 'bronze')->first();
            $loyaltyAccount = CustomerLoyaltyAccount::create([
                'customer_id' => $customer->id,
                'loyalty_tier_id' => $bronzeTier->id,
                'is_active' => true
            ]);
        }

        // Calculate points earned
        $pointsEarned = $loyaltyAccount->calculatePointsForPurchase($amount);
        
        // Add points
        $loyaltyAccount->addPoints(
            $pointsEarned,
            "Purchase points for sale #{$saleId}",
            $saleId,
            now()->addYear()
        );

        // Add spending and check for tier upgrade
        $tierUpgrade = $loyaltyAccount->addSpending($amount);

        return [
            'points_earned' => $pointsEarned,
            'new_balance' => $loyaltyAccount->points_balance,
            'tier_upgrade' => $tierUpgrade
        ];
    }

    /**
     * Get loyalty program statistics
     */
    public function getStats()
    {
        $stats = [
            'total_members' => CustomerLoyaltyAccount::where('is_active', true)->count(),
            'points_issued_today' => LoyaltyPointsTransaction::where('type', 'earned')
                ->whereDate('created_at', today())
                ->sum('points'),
            'points_redeemed_today' => abs(LoyaltyPointsTransaction::where('type', 'redeemed')
                ->whereDate('created_at', today())
                ->sum('points')),
            'new_members_this_month' => CustomerLoyaltyAccount::where('is_active', true)
                ->whereMonth('created_at', now()->month)
                ->count()
        ];

        return response()->json($stats);
    }

    /**
     * Apply loyalty discount to sale
     */
    public function applyDiscount($customerId, $saleAmount)
    {
        $customer = Customer::find($customerId);
        if (!$customer || !$customer->loyaltyAccount) {
            return 0;
        }

        $loyaltyAccount = $customer->loyaltyAccount;
        $discountPercentage = $loyaltyAccount->loyaltyTier->discount_percentage;

        return ($saleAmount * $discountPercentage) / 100;
    }
}
