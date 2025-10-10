@extends('layouts.admin')

@section('title', 'Index')

@section('content')
<div>
    <div class="row">
        <!-- Main Content -->
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-gear me-2"></i>System Settings</h2>
                <div>
                    <button type="button" class="btn btn-outline-warning me-2" onclick="resetSettings()">
                        <i class="bi bi-arrow-clockwise me-1"></i>Reset to Default
                    </button>
                    <button type="submit" form="settingsForm" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>Save Settings
                    </button>
                </div>
            </div>

            <!-- Settings Navigation Tabs -->
            <ul class="nav nav-tabs mb-4" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="company-tab" data-bs-toggle="tab" data-bs-target="#company" type="button" role="tab" aria-controls="company" aria-selected="true">
                        <i class="bi bi-building me-2"></i>Company
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab" aria-controls="general" aria-selected="false">
                        <i class="bi bi-sliders me-2"></i>General
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="receipt-tab" data-bs-toggle="tab" data-bs-target="#receipt" type="button" role="tab" aria-controls="receipt" aria-selected="false">
                        <i class="bi bi-receipt me-2"></i>Receipt
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="payment-tab" data-bs-toggle="tab" data-bs-target="#payment" type="button" role="tab" aria-controls="payment" aria-selected="false">
                        <i class="bi bi-credit-card me-2"></i>Payment
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="inventory-tab" data-bs-toggle="tab" data-bs-target="#inventory" type="button" role="tab" aria-controls="inventory" aria-selected="false">
                        <i class="bi bi-boxes me-2"></i>Inventory
                    </button>
                </li>
            </ul>

            <form id="settingsForm" method="POST" action="{{ route('settings.update') }}">
                @csrf
                @method('PUT')

                <div class="tab-content">
                    <!-- Company Settings -->
                    <div class="tab-pane fade show active" id="company">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-building me-2"></i>Company Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Company Name</label>
                                            <input type="text" class="form-control" name="settings[company][name]" 
                                                   value="{{ $settings['company']['company.name'] ?? 'trackPOS' }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Address</label>
                                            <input type="text" class="form-control" name="settings[company][address]" 
                                                   value="{{ $settings['company']['company.address'] ?? '' }}">
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">City</label>
                                                    <input type="text" class="form-control" name="settings[company][city]" 
                                                           value="{{ $settings['company']['company.city'] ?? '' }}">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">State/Province</label>
                                                    <input type="text" class="form-control" name="settings[company][state]" 
                                                           value="{{ $settings['company']['company.state'] ?? '' }}">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">ZIP/Postal Code</label>
                                            <input type="text" class="form-control" name="settings[company][zip]" 
                                                   value="{{ $settings['company']['company.zip'] ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Phone Number</label>
                                            <input type="text" class="form-control" name="settings[company][phone]" 
                                                   value="{{ $settings['company']['company.phone'] ?? '' }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email Address</label>
                                            <input type="email" class="form-control" name="settings[company][email]" 
                                                   value="{{ $settings['company']['company.email'] ?? '' }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Website</label>
                                            <input type="text" class="form-control" name="settings[company][website]" 
                                                   value="{{ $settings['company']['company.website'] ?? '' }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Tax ID Number</label>
                                            <input type="text" class="form-control" name="settings[company][tax_number]" 
                                                   value="{{ $settings['company']['company.tax_number'] ?? '' }}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- General Settings -->
                    <div class="tab-pane fade" id="general">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-sliders me-2"></i>General Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Timezone</label>
                                            <select class="form-select" name="settings[general][timezone]">
                                                <option value="UTC" {{ ($settings['general']['general.timezone'] ?? 'UTC') == 'UTC' ? 'selected' : '' }}>UTC</option>
                                                <option value="America/New_York" {{ ($settings['general']['general.timezone'] ?? '') == 'America/New_York' ? 'selected' : '' }}>Eastern Time</option>
                                                <option value="America/Chicago" {{ ($settings['general']['general.timezone'] ?? '') == 'America/Chicago' ? 'selected' : '' }}>Central Time</option>
                                                <option value="America/Denver" {{ ($settings['general']['general.timezone'] ?? '') == 'America/Denver' ? 'selected' : '' }}>Mountain Time</option>
                                                <option value="America/Los_Angeles" {{ ($settings['general']['general.timezone'] ?? '') == 'America/Los_Angeles' ? 'selected' : '' }}>Pacific Time</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Date Format</label>
                                            <select class="form-select" name="settings[general][date_format]">
                                                <option value="Y-m-d" {{ ($settings['general']['general.date_format'] ?? 'Y-m-d') == 'Y-m-d' ? 'selected' : '' }}>YYYY-MM-DD</option>
                                                <option value="m/d/Y" {{ ($settings['general']['general.date_format'] ?? '') == 'm/d/Y' ? 'selected' : '' }}>MM/DD/YYYY</option>
                                                <option value="d/m/Y" {{ ($settings['general']['general.date_format'] ?? '') == 'd/m/Y' ? 'selected' : '' }}>DD/MM/YYYY</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Time Format</label>
                                            <select class="form-select" name="settings[general][time_format]">
                                                <option value="H:i:s" {{ ($settings['general']['general.time_format'] ?? 'H:i:s') == 'H:i:s' ? 'selected' : '' }}>24 Hour (HH:MM:SS)</option>
                                                <option value="g:i A" {{ ($settings['general']['general.time_format'] ?? '') == 'g:i A' ? 'selected' : '' }}>12 Hour (H:MM AM/PM)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Currency Code</label>
                                            <input type="text" class="form-control" name="settings[general][currency]" 
                                                   value="{{ $settings['general']['general.currency'] ?? 'USD' }}" maxlength="3">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Currency Symbol</label>
                                            <input type="text" class="form-control" name="settings[general][currency_symbol]" 
                                                   value="{{ $settings['general']['general.currency_symbol'] ?? '$' }}" maxlength="5">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Decimal Places</label>
                                            <select class="form-select" name="settings[general][decimal_places]">
                                                <option value="0" {{ ($settings['general']['general.decimal_places'] ?? '2') == '0' ? 'selected' : '' }}>0</option>
                                                <option value="1" {{ ($settings['general']['general.decimal_places'] ?? '2') == '1' ? 'selected' : '' }}>1</option>
                                                <option value="2" {{ ($settings['general']['general.decimal_places'] ?? '2') == '2' ? 'selected' : '' }}>2</option>
                                                <option value="3" {{ ($settings['general']['general.decimal_places'] ?? '2') == '3' ? 'selected' : '' }}>3</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Receipt Settings -->
                    <div class="tab-pane fade" id="receipt">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Receipt Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Receipt Header</label>
                                            <textarea class="form-control" name="settings[receipt][header]" rows="3">{{ $settings['receipt']['receipt.header'] ?? 'Thank you for your business!' }}</textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Receipt Footer</label>
                                            <textarea class="form-control" name="settings[receipt][footer]" rows="3">{{ $settings['receipt']['receipt.footer'] ?? 'Please come again!' }}</textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[receipt][show_logo]" value="1" 
                                                       {{ ($settings['receipt']['receipt.show_logo'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Show Company Logo</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[receipt][show_tax_number]" value="1" 
                                                       {{ ($settings['receipt']['receipt.show_tax_number'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Show Tax Number</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[receipt][show_cashier]" value="1" 
                                                       {{ ($settings['receipt']['receipt.show_cashier'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Show Cashier Name</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[receipt][auto_print]" value="1" 
                                                       {{ ($settings['receipt']['receipt.auto_print'] ?? false) ? 'checked' : '' }}>
                                                <label class="form-check-label">Auto Print Receipt</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Settings -->
                    <div class="tab-pane fade" id="payment">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-credit-card me-2"></i>Payment Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Default Payment Method</label>
                                            <select class="form-select" name="settings[payment][default_method]">
                                                <option value="cash" {{ ($settings['payment']['payment.default_method'] ?? 'cash') == 'cash' ? 'selected' : '' }}>Cash</option>
                                                <option value="card" {{ ($settings['payment']['payment.default_method'] ?? '') == 'card' ? 'selected' : '' }}>Card</option>
                                                <option value="mobile" {{ ($settings['payment']['payment.default_method'] ?? '') == 'mobile' ? 'selected' : '' }}>Mobile Payment</option>
                                                <option value="bank_transfer" {{ ($settings['payment']['payment.default_method'] ?? '') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[payment][require_customer_info]" value="1" 
                                                       {{ ($settings['payment']['payment.require_customer_info'] ?? false) ? 'checked' : '' }}>
                                                <label class="form-check-label">Require Customer Information</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Enabled Payment Methods</h6>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[payment][enable_cash]" value="1" 
                                                       {{ ($settings['payment']['payment.enable_cash'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Cash Payments</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[payment][enable_card]" value="1" 
                                                       {{ ($settings['payment']['payment.enable_card'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Card Payments</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[payment][enable_mobile]" value="1" 
                                                       {{ ($settings['payment']['payment.enable_mobile'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Mobile Payments</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[payment][enable_bank_transfer]" value="1" 
                                                       {{ ($settings['payment']['payment.enable_bank_transfer'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Bank Transfer</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Inventory Settings -->
                    <div class="tab-pane fade" id="inventory">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-boxes me-2"></i>Inventory Settings</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Low Stock Alert Threshold</label>
                                            <input type="number" class="form-control" name="settings[inventory][low_stock_threshold]" 
                                                   value="{{ $settings['inventory']['inventory.low_stock_threshold'] ?? '10' }}" min="0">
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[inventory][enable_stock_alerts]" value="1" 
                                                       {{ ($settings['inventory']['inventory.enable_stock_alerts'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Enable Stock Alerts</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[inventory][auto_deduct_stock]" value="1" 
                                                       {{ ($settings['inventory']['inventory.auto_deduct_stock'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label">Auto Deduct Stock on Sale</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[inventory][allow_negative_stock]" value="1" 
                                                       {{ ($settings['inventory']['inventory.allow_negative_stock'] ?? false) ? 'checked' : '' }}>
                                                <label class="form-check-label">Allow Negative Stock</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="settings[inventory][track_serial_numbers]" value="1" 
                                                       {{ ($settings['inventory']['inventory.track_serial_numbers'] ?? false) ? 'checked' : '' }}>
                                                <label class="form-check-label">Track Serial Numbers</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetSettings() {
    if (confirm('Are you sure you want to reset all settings to default values? This action cannot be undone.')) {
        window.location.href = '{{ route("settings.reset") }}';
    }
}
</script>
@endsection