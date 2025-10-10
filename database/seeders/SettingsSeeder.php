<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            // Company Settings
            'company.name' => ['trackPOS', 'string', 'Company Name'],
            'company.address' => ['123 Business Street', 'string', 'Company Address'],
            'company.city' => ['Business City', 'string', 'City'],
            'company.state' => ['State', 'string', 'State/Province'],
            'company.zip' => ['12345', 'string', 'ZIP/Postal Code'],
            'company.phone' => ['(555) 123-4567', 'string', 'Phone Number'],
            'company.email' => ['info@trackpos.com', 'string', 'Email Address'],
            'company.website' => ['www.trackpos.com', 'string', 'Website'],
            'company.tax_number' => ['TAX123456789', 'string', 'Tax ID Number'],

            // General Settings
            'general.timezone' => ['UTC', 'string', 'Timezone'],
            'general.date_format' => ['Y-m-d', 'string', 'Date Format'],
            'general.time_format' => ['H:i:s', 'string', 'Time Format'],
            'general.currency' => ['USD', 'string', 'Currency Code'],
            'general.currency_symbol' => ['$', 'string', 'Currency Symbol'],
            'general.decimal_places' => ['2', 'number', 'Decimal Places'],
            'general.language' => ['en', 'string', 'Default Language'],

            // Receipt Settings
            'receipt.header' => ['Thank you for your business!', 'string', 'Receipt Header'],
            'receipt.footer' => ['Please come again!', 'string', 'Receipt Footer'],
            'receipt.show_logo' => ['1', 'boolean', 'Show Company Logo'],
            'receipt.show_tax_number' => ['1', 'boolean', 'Show Tax Number'],
            'receipt.show_cashier' => ['1', 'boolean', 'Show Cashier Name'],
            'receipt.auto_print' => ['0', 'boolean', 'Auto Print Receipt'],

            // Payment Settings
            'payment.default_method' => ['cash', 'string', 'Default Payment Method'],
            'payment.enable_cash' => ['1', 'boolean', 'Enable Cash Payments'],
            'payment.enable_card' => ['1', 'boolean', 'Enable Card Payments'],
            'payment.enable_mobile' => ['1', 'boolean', 'Enable Mobile Payments'],
            'payment.enable_bank_transfer' => ['1', 'boolean', 'Enable Bank Transfer'],
            'payment.require_customer_info' => ['0', 'boolean', 'Require Customer Info'],

            // Inventory Settings
            'inventory.low_stock_threshold' => ['10', 'number', 'Low Stock Alert Threshold'],
            'inventory.enable_stock_alerts' => ['1', 'boolean', 'Enable Stock Alerts'],
            'inventory.auto_deduct_stock' => ['1', 'boolean', 'Auto Deduct Stock on Sale'],
            'inventory.allow_negative_stock' => ['0', 'boolean', 'Allow Negative Stock'],
            'inventory.track_serial_numbers' => ['0', 'boolean', 'Track Serial Numbers'],
        ];

        foreach ($defaults as $key => $config) {
            [$value, $type, $description] = $config;
            $group = explode('.', $key)[0];
            
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'type' => $type,
                    'group' => $group,
                    'description' => $description
                ]
            );
        }
    }
}
