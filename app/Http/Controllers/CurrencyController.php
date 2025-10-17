<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Services\CurrencyService;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    protected $currencyService;

    public function __construct(CurrencyService $currencyService)
    {
        $this->currencyService = $currencyService;
    }

    public function index()
    {
        $currencies = Currency::orderBy('code')->paginate(20);
        $baseCurrency = Currency::getBaseCurrency();
        
        return view('currencies.index', compact('currencies', 'baseCurrency'));
    }

    public function create()
    {
        $popularCurrencies = $this->currencyService->getPopularCurrencies();
        
        return view('currencies.create', compact('popularCurrencies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:3|unique:currencies,code',
            'name' => 'required|string|max:255',
            'symbol' => 'required|string|max:10',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'decimal_places' => 'required|integer|min:0|max:8',
            'is_active' => 'boolean'
        ]);

        // Ensure only one base currency exists
        if ($request->boolean('is_base')) {
            Currency::where('is_base', true)->update(['is_base' => false]);
        }

        Currency::create([
            'code' => strtoupper($request->code),
            'name' => $request->name,
            'symbol' => $request->symbol,
            'exchange_rate' => $request->exchange_rate,
            'decimal_places' => $request->decimal_places,
            'is_base' => $request->boolean('is_base'),
            'is_active' => $request->boolean('is_active', true)
        ]);

        return redirect()->route('currencies.index')
            ->with('success', 'Currency created successfully.');
    }

    public function show(Currency $currency)
    {
        $exchangeHistory = $this->currencyService->getExchangeRateHistory($currency->code);
        
        return view('currencies.show', compact('currency', 'exchangeHistory'));
    }

    public function edit(Currency $currency)
    {
        return view('currencies.edit', compact('currency'));
    }

    public function update(Request $request, Currency $currency)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'symbol' => 'required|string|max:10',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'decimal_places' => 'required|integer|min:0|max:8',
            'is_active' => 'boolean'
        ]);

        // Ensure only one base currency exists
        if ($request->boolean('is_base') && !$currency->is_base) {
            Currency::where('is_base', true)->update(['is_base' => false]);
        }

        $currency->update([
            'name' => $request->name,
            'symbol' => $request->symbol,
            'exchange_rate' => $request->exchange_rate,
            'decimal_places' => $request->decimal_places,
            'is_base' => $request->boolean('is_base'),
            'is_active' => $request->boolean('is_active')
        ]);

        return redirect()->route('currencies.index')
            ->with('success', 'Currency updated successfully.');
    }

    public function destroy(Currency $currency)
    {
        if ($currency->is_base) {
            return redirect()->back()
                ->with('error', 'Cannot delete the base currency.');
        }

        // Check if currency is being used
        if ($currency->sales()->exists() || $currency->purchaseOrders()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete currency that is being used in transactions.');
        }

        $currency->delete();

        return redirect()->route('currencies.index')
            ->with('success', 'Currency deleted successfully.');
    }

    public function updateRates()
    {
        $success = $this->currencyService->updateExchangeRates();
        
        if ($success) {
            return redirect()->back()
                ->with('success', 'Exchange rates updated successfully.');
        } else {
            return redirect()->back()
                ->with('error', 'Failed to update exchange rates. Please try again.');
        }
    }

    public function convert(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'from_currency' => 'required|exists:currencies,code',
            'to_currency' => 'required|exists:currencies,code'
        ]);

        try {
            $convertedAmount = $this->currencyService->convert(
                $request->amount,
                $request->from_currency,
                $request->to_currency
            );

            $fromCurrency = Currency::where('code', $request->from_currency)->first();
            $toCurrency = Currency::where('code', $request->to_currency)->first();

            return response()->json([
                'success' => true,
                'original_amount' => $request->amount,
                'converted_amount' => round($convertedAmount, $toCurrency->decimal_places),
                'from_currency' => $fromCurrency,
                'to_currency' => $toCurrency,
                'formatted_original' => $fromCurrency->formatAmount($request->amount),
                'formatted_converted' => $toCurrency->formatAmount($convertedAmount)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function calculator()
    {
        $currencies = Currency::active()->orderBy('code')->get();
        
        return view('currencies.calculator', compact('currencies'));
    }

    public function rates()
    {
        $baseCurrency = Currency::getBaseCurrency();
        $currencies = Currency::active()->where('is_base', false)->orderBy('code')->get();
        
        return view('currencies.rates', compact('baseCurrency', 'currencies'));
    }

    public function setBase(Currency $currency)
    {
        // Remove base status from all currencies
        Currency::where('is_base', true)->update(['is_base' => false]);
        
        // Set new base currency
        $currency->update(['is_base' => true, 'exchange_rate' => 1.000000]);
        
        return redirect()->back()
            ->with('success', "Base currency set to {$currency->name}.");
    }

    public function toggle(Currency $currency)
    {
        if ($currency->is_base && $currency->is_active) {
            return redirect()->back()
                ->with('error', 'Cannot deactivate the base currency.');
        }

        $currency->update(['is_active' => !$currency->is_active]);
        
        $status = $currency->is_active ? 'activated' : 'deactivated';
        
        return redirect()->back()
            ->with('success', "Currency {$status} successfully.");
    }
}