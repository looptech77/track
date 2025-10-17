<?php

namespace App\Services;

use App\Models\Currency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CurrencyService
{
    protected $baseCurrency;

    public function __construct()
    {
        $this->baseCurrency = Currency::getBaseCurrency();
    }

    public function convert($amount, $fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        $fromCurrencyModel = $this->getCurrency($fromCurrency);
        $toCurrencyModel = $this->getCurrency($toCurrency);

        if (!$fromCurrencyModel || !$toCurrencyModel) {
            throw new \Exception('Currency not found');
        }

        // Convert to base currency first
        $baseAmount = $fromCurrencyModel->convertToBase($amount);
        
        // Then convert to target currency
        return $toCurrencyModel->convertFromBase($baseAmount);
    }

    public function convertToBase($amount, $currency)
    {
        $currencyModel = $this->getCurrency($currency);
        
        if (!$currencyModel) {
            throw new \Exception('Currency not found');
        }

        return $currencyModel->convertToBase($amount);
    }

    public function convertFromBase($amount, $currency)
    {
        $currencyModel = $this->getCurrency($currency);
        
        if (!$currencyModel) {
            throw new \Exception('Currency not found');
        }

        return $currencyModel->convertFromBase($amount);
    }

    public function formatAmount($amount, $currency)
    {
        $currencyModel = $this->getCurrency($currency);
        
        if (!$currencyModel) {
            return number_format($amount, 2);
        }

        return $currencyModel->formatAmount($amount);
    }

    public function getCurrency($currency)
    {
        if ($currency instanceof Currency) {
            return $currency;
        }

        if (is_string($currency)) {
            return Currency::where('code', $currency)->first();
        }

        if (is_numeric($currency)) {
            return Currency::find($currency);
        }

        return null;
    }

    public function getActiveCurrencies()
    {
        return Currency::getActiveCurrencies();
    }

    public function getBaseCurrency()
    {
        return $this->baseCurrency;
    }

    public function updateExchangeRates()
    {
        try {
            $baseCurrency = $this->getBaseCurrency();
            if (!$baseCurrency) {
                Log::error('No base currency found');
                return false;
            }

            $currencies = Currency::where('is_active', true)
                ->where('is_base', false)
                ->get();

            foreach ($currencies as $currency) {
                $rate = $this->fetchExchangeRate($baseCurrency->code, $currency->code);
                if ($rate) {
                    $currency->update(['exchange_rate' => $rate]);
                    Log::info("Updated exchange rate for {$currency->code}: {$rate}");
                }
            }

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to update exchange rates: ' . $e->getMessage());
            return false;
        }
    }

    protected function fetchExchangeRate($from, $to)
    {
        try {
            // Using a free API service (you can replace with your preferred service)
            $cacheKey = "exchange_rate_{$from}_{$to}";
            
            return Cache::remember($cacheKey, 3600, function () use ($from, $to) {
                // Example using exchangerate-api.com (free tier)
                $response = Http::get("https://api.exchangerate-api.com/v4/latest/{$from}");
                
                if ($response->successful()) {
                    $data = $response->json();
                    return $data['rates'][$to] ?? null;
                }
                
                return null;
            });
        } catch (\Exception $e) {
            Log::error("Failed to fetch exchange rate for {$from} to {$to}: " . $e->getMessage());
            return null;
        }
    }

    public function getExchangeRateHistory($currency, $days = 30)
    {
        // This would typically fetch from a database table storing historical rates
        // For now, return mock data
        $history = [];
        $baseRate = $this->getCurrency($currency)->exchange_rate;
        
        for ($i = $days; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $variation = (rand(-500, 500) / 10000); // Small random variation
            $rate = $baseRate + ($baseRate * $variation);
            
            $history[] = [
                'date' => $date->format('Y-m-d'),
                'rate' => round($rate, 6)
            ];
        }
        
        return $history;
    }

    public function calculateCurrencyGainLoss($originalAmount, $originalCurrency, $currentCurrency, $transactionDate)
    {
        try {
            $originalRate = $this->getHistoricalRate($originalCurrency, $transactionDate);
            $currentRate = $this->getCurrency($originalCurrency)->exchange_rate;
            
            $originalBaseAmount = $originalAmount / $originalRate;
            $currentAmount = $originalBaseAmount * $currentRate;
            
            $gainLoss = $currentAmount - $originalAmount;
            
            return [
                'original_amount' => $originalAmount,
                'current_amount' => $currentAmount,
                'gain_loss' => $gainLoss,
                'percentage' => ($gainLoss / $originalAmount) * 100
            ];
        } catch (\Exception $e) {
            Log::error('Failed to calculate currency gain/loss: ' . $e->getMessage());
            return null;
        }
    }

    protected function getHistoricalRate($currency, $date)
    {
        // This would typically fetch from historical rates table
        // For now, return current rate with small variation
        $currentRate = $this->getCurrency($currency)->exchange_rate;
        $variation = (rand(-1000, 1000) / 100000); // Small random variation
        
        return $currentRate + ($currentRate * $variation);
    }

    public function getPopularCurrencies()
    {
        return [
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$'],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€'],
            ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£'],
            ['code' => 'JPY', 'name' => 'Japanese Yen', 'symbol' => '¥'],
            ['code' => 'CAD', 'name' => 'Canadian Dollar', 'symbol' => 'C$'],
            ['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => 'A$'],
            ['code' => 'CHF', 'name' => 'Swiss Franc', 'symbol' => 'CHF'],
            ['code' => 'CNY', 'name' => 'Chinese Yuan', 'symbol' => '¥'],
            ['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹'],
            ['code' => 'BRL', 'name' => 'Brazilian Real', 'symbol' => 'R$']
        ];
    }
}