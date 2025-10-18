<?php

namespace Database\Seeders;

use App\Models\LoyaltyTier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LoyaltyTierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tiers = [
            [
                'name' => 'Bronze',
                'slug' => 'bronze',
                'description' => 'Welcome to our loyalty program! Start earning points with every purchase.',
                'min_spending' => 0,
                'points_multiplier' => 1.0,
                'discount_percentage' => 0,
                'benefits' => [
                    ['icon' => 'bi-star', 'text' => 'Earn 1 point per $1 spent'],
                    ['icon' => 'bi-gift', 'text' => 'Birthday surprise'],
                    ['icon' => 'bi-envelope', 'text' => 'Exclusive member emails']
                ],
                'color' => '#CD7F32',
                'icon' => 'bi-award',
                'sort_order' => 1
            ],
            [
                'name' => 'Silver',
                'slug' => 'silver',
                'description' => 'You\'re making great progress! Enjoy enhanced rewards and benefits.',
                'min_spending' => 500,
                'points_multiplier' => 1.25,
                'discount_percentage' => 5,
                'benefits' => [
                    ['icon' => 'bi-star-fill', 'text' => 'Earn 1.25 points per $1 spent'],
                    ['icon' => 'bi-percent', 'text' => '5% discount on all purchases'],
                    ['icon' => 'bi-gift', 'text' => 'Enhanced birthday rewards'],
                    ['icon' => 'bi-calendar-event', 'text' => 'Early access to sales']
                ],
                'color' => '#C0C0C0',
                'icon' => 'bi-award-fill',
                'sort_order' => 2
            ],
            [
                'name' => 'Gold',
                'slug' => 'gold',
                'description' => 'You\'re a valued customer! Enjoy premium benefits and exclusive perks.',
                'min_spending' => 1500,
                'points_multiplier' => 1.5,
                'discount_percentage' => 10,
                'benefits' => [
                    ['icon' => 'bi-stars', 'text' => 'Earn 1.5 points per $1 spent'],
                    ['icon' => 'bi-percent', 'text' => '10% discount on all purchases'],
                    ['icon' => 'bi-truck', 'text' => 'Free shipping on all orders'],
                    ['icon' => 'bi-headset', 'text' => 'Priority customer support'],
                    ['icon' => 'bi-calendar-star', 'text' => 'Exclusive member events']
                ],
                'color' => '#FFD700',
                'icon' => 'bi-gem',
                'sort_order' => 3
            ],
            [
                'name' => 'Platinum',
                'slug' => 'platinum',
                'description' => 'Our most exclusive tier! Experience the ultimate in rewards and service.',
                'min_spending' => 3000,
                'points_multiplier' => 2.0,
                'discount_percentage' => 15,
                'benefits' => [
                    ['icon' => 'bi-lightning-fill', 'text' => 'Earn 2 points per $1 spent'],
                    ['icon' => 'bi-percent', 'text' => '15% discount on all purchases'],
                    ['icon' => 'bi-truck', 'text' => 'Free express shipping'],
                    ['icon' => 'bi-person-check', 'text' => 'Dedicated account manager'],
                    ['icon' => 'bi-calendar-heart', 'text' => 'VIP events and experiences'],
                    ['icon' => 'bi-gift-fill', 'text' => 'Exclusive platinum rewards']
                ],
                'color' => '#E5E4E2',
                'icon' => 'bi-diamond-fill',
                'sort_order' => 4
            ]
        ];

        foreach ($tiers as $tier) {
            LoyaltyTier::create($tier);
        }
    }
}
