<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,manager');
    }

    /**
     * Display settings page
     */
    public function index()
    {
        $settings = [
            'company' => Setting::getByGroup('company'),
            'general' => Setting::getByGroup('general'),
            'receipt' => Setting::getByGroup('receipt'),
            'payment' => Setting::getByGroup('payment'),
            'inventory' => Setting::getByGroup('inventory'),
        ];

        return view('settings.index', compact('settings'));
    }

    /**
     * Update settings
     */
    public function update(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
        ]);

        foreach ($request->settings as $group => $groupSettings) {
            foreach ($groupSettings as $key => $value) {
                $fullKey = $group . '.' . $key;
                
                // Determine type based on value
                $type = 'string';
                if (is_bool($value)) {
                    $type = 'boolean';
                    $value = $value ? '1' : '0';
                } elseif (is_numeric($value)) {
                    $type = 'number';
                } elseif (is_array($value)) {
                    $type = 'json';
                    $value = json_encode($value);
                }

                Setting::set($fullKey, $value, $type, $group);
            }
        }

        return redirect()->route('settings.index')
            ->with('success', 'Settings updated successfully!');
    }

    /**
     * Reset settings to default
     */
    public function reset()
    {
        $this->seedDefaultSettings();
        
        return redirect()->route('settings.index')
            ->with('success', 'Settings reset to default values!');
    }

    /**
     * Seed default settings
     */
    private function seedDefaultSettings()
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
