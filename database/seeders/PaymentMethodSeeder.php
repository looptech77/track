<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $paymentMethods = [
            [
                'name' => 'Cash',
                'type' => 'cash',
                'icon' => 'bi bi-cash-coin',
                'color' => '#28a745',
                'is_active' => true,
                'requires_reference' => false,
                'processing_fee_percentage' => 0,
                'processing_fee_fixed' => 0,
                'sort_order' => 1,
                'settings' => []
            ],
            [
                'name' => 'Credit Card',
                'type' => 'card',
                'icon' => 'bi bi-credit-card',
                'color' => '#007bff',
                'is_active' => true,
                'requires_reference' => true,
                'processing_fee_percentage' => 2.9,
                'processing_fee_fixed' => 0.30,
                'sort_order' => 2,
                'settings' => [
                    'accepted_cards' => ['visa', 'mastercard', 'amex'],
                    'require_signature' => true,
                    'require_cvv' => true
                ]
            ],
            [
                'name' => 'Debit Card',
                'type' => 'card',
                'icon' => 'bi bi-credit-card-2-front',
                'color' => '#6f42c1',
                'is_active' => true,
                'requires_reference' => true,
                'processing_fee_percentage' => 1.5,
                'processing_fee_fixed' => 0.25,
                'sort_order' => 3,
                'settings' => [
                    'require_pin' => true,
                    'daily_limit' => 1000
                ]
            ],
            [
                'name' => 'PayPal',
                'type' => 'digital_wallet',
                'icon' => 'bi bi-paypal',
                'color' => '#0070ba',
                'is_active' => true,
                'requires_reference' => true,
                'processing_fee_percentage' => 3.49,
                'processing_fee_fixed' => 0.49,
                'sort_order' => 4,
                'settings' => [
                    'api_mode' => 'sandbox',
                    'client_id' => '',
                    'client_secret' => ''
                ]
            ],
            [
                'name' => 'Apple Pay',
                'type' => 'digital_wallet',
                'icon' => 'bi bi-apple',
                'color' => '#000000',
                'is_active' => true,
                'requires_reference' => true,
                'processing_fee_percentage' => 2.9,
                'processing_fee_fixed' => 0.30,
                'sort_order' => 5,
                'settings' => [
                    'merchant_id' => '',
                    'certificate_path' => ''
                ]
            ],
            [
                'name' => 'Google Pay',
                'type' => 'digital_wallet',
                'icon' => 'bi bi-google',
                'color' => '#4285f4',
                'is_active' => true,
                'requires_reference' => true,
                'processing_fee_percentage' => 2.9,
                'processing_fee_fixed' => 0.30,
                'sort_order' => 6,
                'settings' => [
                    'merchant_id' => '',
                    'gateway' => 'stripe'
                ]
            ],
            [
                'name' => 'Bank Transfer',
                'type' => 'bank_transfer',
                'icon' => 'bi bi-bank',
                'color' => '#17a2b8',
                'is_active' => true,
                'requires_reference' => true,
                'processing_fee_percentage' => 0.5,
                'processing_fee_fixed' => 1.00,
                'sort_order' => 7,
                'settings' => [
                    'account_number' => '',
                    'routing_number' => '',
                    'bank_name' => ''
                ]
            ],
            [
                'name' => 'Store Credit',
                'type' => 'store_credit',
                'icon' => 'bi bi-gift',
                'color' => '#fd7e14',
                'is_active' => true,
                'requires_reference' => true,
                'processing_fee_percentage' => 0,
                'processing_fee_fixed' => 0,
                'sort_order' => 8,
                'settings' => [
                    'expiry_days' => 365,
                    'transferable' => false
                ]
            ]
        ];

        foreach ($paymentMethods as $method) {
            \App\Models\PaymentMethod::updateOrCreate(
                ['name' => $method['name'], 'type' => $method['type']],
                $method
            );
        }
    }
}
