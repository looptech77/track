<?php

namespace App\Services;

use App\Models\Tax;
use App\Models\Product;
use App\Models\Category;
use App\Models\Sale;
use App\Models\SaleItem;

class TaxService
{
    public function calculateItemTax(Product $product, $quantity, $unitPrice, $discountAmount = 0)
    {
        $subtotal = ($unitPrice * $quantity) - $discountAmount;
        $taxes = $this->getApplicableTaxes($product);
        
        $taxDetails = [];
        $totalTaxAmount = 0;
        
        foreach ($taxes as $tax) {
            $taxAmount = $tax->calculateTax($subtotal);
            $taxDetails[] = [
                'tax_id' => $tax->id,
                'tax_name' => $tax->name,
                'tax_rate' => $tax->rate,
                'tax_type' => $tax->type,
                'tax_amount' => $taxAmount,
                'is_inclusive' => $tax->is_inclusive
            ];
            
            if (!$tax->is_inclusive) {
                $totalTaxAmount += $taxAmount;
            }
        }
        
        return [
            'subtotal' => $subtotal,
            'tax_amount' => $totalTaxAmount,
            'total' => $subtotal + $totalTaxAmount,
            'tax_details' => $taxDetails
        ];
    }

    public function calculateSaleTax(Sale $sale)
    {
        $totalTaxAmount = 0;
        $taxBreakdown = [];
        $itemsTotal = 0;
        
        foreach ($sale->items as $item) {
            $itemTax = $this->calculateItemTax(
                $item->product,
                $item->quantity,
                $item->unit_price,
                $item->discount_amount ?? 0
            );
            
            $itemsTotal += $itemTax['subtotal'];
            $totalTaxAmount += $itemTax['tax_amount'];
            
            // Aggregate tax breakdown
            foreach ($itemTax['tax_details'] as $taxDetail) {
                $taxId = $taxDetail['tax_id'];
                
                if (!isset($taxBreakdown[$taxId])) {
                    $taxBreakdown[$taxId] = [
                        'tax_name' => $taxDetail['tax_name'],
                        'tax_rate' => $taxDetail['tax_rate'],
                        'tax_type' => $taxDetail['tax_type'],
                        'tax_amount' => 0,
                        'is_inclusive' => $taxDetail['is_inclusive']
                    ];
                }
                
                $taxBreakdown[$taxId]['tax_amount'] += $taxDetail['tax_amount'];
            }
        }
        
        // Apply sale-level discounts proportionally
        if ($sale->discount_amount > 0) {
            $discountRatio = $sale->discount_amount / $itemsTotal;
            $totalTaxAmount *= (1 - $discountRatio);
            
            foreach ($taxBreakdown as &$tax) {
                $tax['tax_amount'] *= (1 - $discountRatio);
            }
        }
        
        return [
            'items_total' => $itemsTotal,
            'discount_amount' => $sale->discount_amount ?? 0,
            'subtotal' => $itemsTotal - ($sale->discount_amount ?? 0),
            'tax_amount' => $totalTaxAmount,
            'total' => $itemsTotal - ($sale->discount_amount ?? 0) + $totalTaxAmount,
            'tax_breakdown' => array_values($taxBreakdown)
        ];
    }

    public function getApplicableTaxes(Product $product)
    {
        $taxes = collect();
        
        // Get taxes directly assigned to the product
        $productTaxes = $product->taxes()->active()->get();
        $taxes = $taxes->merge($productTaxes);
        
        // Get taxes assigned to the product's category
        if ($product->category) {
            $categoryTaxes = $product->category->taxes()->active()->get();
            $taxes = $taxes->merge($categoryTaxes);
        }
        
        // Get global taxes that apply to all products
        $globalTaxes = Tax::active()
            ->where(function($query) {
                $query->whereJsonContains('applies_to', 'all')
                      ->orWhereJsonContains('applies_to', 'products')
                      ->orWhereNull('applies_to');
            })
            ->whereDoesntHave('products')
            ->whereDoesntHave('categories')
            ->get();
        
        $taxes = $taxes->merge($globalTaxes);
        
        // Remove duplicates
        return $taxes->unique('id');
    }

    public function calculateTaxByLocation($amount, $location = null)
    {
        // This would implement location-based tax calculation
        // For now, return a simple calculation
        $defaultTaxRate = 0.08; // 8% default tax rate
        
        return [
            'tax_amount' => $amount * $defaultTaxRate,
            'tax_rate' => $defaultTaxRate,
            'location' => $location ?? 'Default'
        ];
    }

    public function getTaxReport($startDate, $endDate)
    {
        $sales = Sale::whereBetween('created_at', [$startDate, $endDate])
            ->with(['items.product'])
            ->get();
        
        $taxSummary = [];
        $totalTaxCollected = 0;
        
        foreach ($sales as $sale) {
            $saleTax = $this->calculateSaleTax($sale);
            $totalTaxCollected += $saleTax['tax_amount'];
            
            foreach ($saleTax['tax_breakdown'] as $tax) {
                $taxName = $tax['tax_name'];
                
                if (!isset($taxSummary[$taxName])) {
                    $taxSummary[$taxName] = [
                        'tax_name' => $taxName,
                        'tax_rate' => $tax['tax_rate'],
                        'tax_type' => $tax['tax_type'],
                        'total_amount' => 0,
                        'transaction_count' => 0
                    ];
                }
                
                $taxSummary[$taxName]['total_amount'] += $tax['tax_amount'];
                $taxSummary[$taxName]['transaction_count']++;
            }
        }
        
        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'total_tax_collected' => $totalTaxCollected,
            'tax_breakdown' => array_values($taxSummary),
            'total_sales' => $sales->count(),
            'average_tax_per_sale' => $sales->count() > 0 ? $totalTaxCollected / $sales->count() : 0
        ];
    }

    public function validateTaxConfiguration(Tax $tax)
    {
        $errors = [];
        
        if ($tax->rate < 0) {
            $errors[] = 'Tax rate cannot be negative';
        }
        
        if ($tax->type === Tax::TYPE_PERCENTAGE && $tax->rate > 100) {
            $errors[] = 'Percentage tax rate cannot exceed 100%';
        }
        
        if ($tax->type === Tax::TYPE_FIXED && $tax->rate > 1000) {
            $errors[] = 'Fixed tax amount seems unusually high';
        }
        
        // Check for conflicting taxes
        $conflictingTaxes = Tax::active()
            ->where('id', '!=', $tax->id)
            ->where('name', $tax->name)
            ->exists();
        
        if ($conflictingTaxes) {
            $errors[] = 'A tax with this name already exists';
        }
        
        return $errors;
    }

    public function createTaxGroup($name, $taxes)
    {
        // This would create a tax group containing multiple taxes
        // For complex tax scenarios like compound taxes
        return [
            'name' => $name,
            'taxes' => $taxes,
            'total_rate' => collect($taxes)->sum('rate')
        ];
    }

    public function calculateCompoundTax($amount, $taxes)
    {
        $totalAmount = $amount;
        $taxDetails = [];
        
        foreach ($taxes as $tax) {
            $taxAmount = $tax->calculateTax($totalAmount);
            $taxDetails[] = [
                'tax' => $tax,
                'base_amount' => $totalAmount,
                'tax_amount' => $taxAmount
            ];
            
            if (!$tax->is_inclusive) {
                $totalAmount += $taxAmount;
            }
        }
        
        return [
            'original_amount' => $amount,
            'total_amount' => $totalAmount,
            'total_tax' => $totalAmount - $amount,
            'tax_details' => $taxDetails
        ];
    }

    public function getTaxRatesByCategory()
    {
        $categories = Category::with(['taxes' => function($query) {
            $query->active();
        }])->get();
        
        $categoryTaxRates = [];
        
        foreach ($categories as $category) {
            $totalRate = $category->taxes->where('type', Tax::TYPE_PERCENTAGE)->sum('rate');
            $fixedAmount = $category->taxes->where('type', Tax::TYPE_FIXED)->sum('rate');
            
            $categoryTaxRates[] = [
                'category' => $category->name,
                'percentage_rate' => $totalRate,
                'fixed_amount' => $fixedAmount,
                'tax_count' => $category->taxes->count()
            ];
        }
        
        return $categoryTaxRates;
    }
}