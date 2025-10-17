<?php

namespace App\Http\Controllers;

use App\Models\Tax;
use App\Models\Product;
use App\Models\Category;
use App\Services\TaxService;
use Illuminate\Http\Request;

class TaxController extends Controller
{
    protected $taxService;

    public function __construct(TaxService $taxService)
    {
        $this->taxService = $taxService;
    }

    public function index()
    {
        $taxes = Tax::orderBy('name')->paginate(20);
        
        return view('taxes.index', compact('taxes'));
    }

    public function create()
    {
        $types = Tax::getTypes();
        $appliesTo = Tax::getAppliesTo();
        
        return view('taxes.create', compact('types', 'appliesTo'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:taxes,name',
            'rate' => 'required|numeric|min:0',
            'type' => 'required|in:percentage,fixed',
            'is_active' => 'boolean',
            'is_inclusive' => 'boolean',
            'description' => 'nullable|string|max:1000',
            'applies_to' => 'nullable|array',
            'applies_to.*' => 'in:all,products,services,shipping'
        ]);

        // Additional validation based on type
        if ($request->type === 'percentage' && $request->rate > 100) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['rate' => 'Percentage rate cannot exceed 100%']);
        }

        $tax = Tax::create([
            'name' => $request->name,
            'rate' => $request->rate,
            'type' => $request->type,
            'is_active' => $request->boolean('is_active', true),
            'is_inclusive' => $request->boolean('is_inclusive'),
            'description' => $request->description,
            'applies_to' => $request->applies_to ?? []
        ]);

        // Validate tax configuration
        $errors = $this->taxService->validateTaxConfiguration($tax);
        if (!empty($errors)) {
            $tax->delete();
            return redirect()->back()
                ->withInput()
                ->withErrors(['validation' => implode(', ', $errors)]);
        }

        return redirect()->route('taxes.index')
            ->with('success', 'Tax created successfully.');
    }

    public function show(Tax $tax)
    {
        $tax->load(['products', 'categories']);
        
        // Get tax usage statistics
        $stats = [
            'products_count' => $tax->products()->count(),
            'categories_count' => $tax->categories()->count(),
            'total_usage' => $tax->products()->count() + $tax->categories()->count()
        ];
        
        return view('taxes.show', compact('tax', 'stats'));
    }

    public function edit(Tax $tax)
    {
        $types = Tax::getTypes();
        $appliesTo = Tax::getAppliesTo();
        
        return view('taxes.edit', compact('tax', 'types', 'appliesTo'));
    }

    public function update(Request $request, Tax $tax)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:taxes,name,' . $tax->id,
            'rate' => 'required|numeric|min:0',
            'type' => 'required|in:percentage,fixed',
            'is_active' => 'boolean',
            'is_inclusive' => 'boolean',
            'description' => 'nullable|string|max:1000',
            'applies_to' => 'nullable|array',
            'applies_to.*' => 'in:all,products,services,shipping'
        ]);

        // Additional validation based on type
        if ($request->type === 'percentage' && $request->rate > 100) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['rate' => 'Percentage rate cannot exceed 100%']);
        }

        $tax->update([
            'name' => $request->name,
            'rate' => $request->rate,
            'type' => $request->type,
            'is_active' => $request->boolean('is_active'),
            'is_inclusive' => $request->boolean('is_inclusive'),
            'description' => $request->description,
            'applies_to' => $request->applies_to ?? []
        ]);

        return redirect()->route('taxes.index')
            ->with('success', 'Tax updated successfully.');
    }

    public function destroy(Tax $tax)
    {
        // Check if tax is being used
        if ($tax->products()->exists() || $tax->categories()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete tax that is assigned to products or categories.');
        }

        $tax->delete();

        return redirect()->route('taxes.index')
            ->with('success', 'Tax deleted successfully.');
    }

    public function toggle(Tax $tax)
    {
        $tax->update(['is_active' => !$tax->is_active]);
        
        $status = $tax->is_active ? 'activated' : 'deactivated';
        
        return redirect()->back()
            ->with('success', "Tax {$status} successfully.");
    }

    public function assignToProduct(Request $request, Tax $tax)
    {
        $request->validate([
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id'
        ]);

        $tax->products()->syncWithoutDetaching($request->product_ids);

        return redirect()->back()
            ->with('success', 'Tax assigned to products successfully.');
    }

    public function assignToCategory(Request $request, Tax $tax)
    {
        $request->validate([
            'category_ids' => 'required|array',
            'category_ids.*' => 'exists:categories,id'
        ]);

        $tax->categories()->syncWithoutDetaching($request->category_ids);

        return redirect()->back()
            ->with('success', 'Tax assigned to categories successfully.');
    }

    public function removeFromProduct(Tax $tax, Product $product)
    {
        $tax->products()->detach($product->id);

        return redirect()->back()
            ->with('success', 'Tax removed from product successfully.');
    }

    public function removeFromCategory(Tax $tax, Category $category)
    {
        $tax->categories()->detach($category->id);

        return redirect()->back()
            ->with('success', 'Tax removed from category successfully.');
    }

    public function calculator()
    {
        $taxes = Tax::active()->orderBy('name')->get();
        
        return view('taxes.calculator', compact('taxes'));
    }

    public function calculate(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'tax_ids' => 'required|array',
            'tax_ids.*' => 'exists:taxes,id',
            'calculation_type' => 'required|in:exclusive,inclusive'
        ]);

        $taxes = Tax::whereIn('id', $request->tax_ids)->get();
        $amount = $request->amount;
        $calculationType = $request->calculation_type;

        if ($calculationType === 'inclusive') {
            // Calculate tax-inclusive amount
            $result = $this->taxService->calculateCompoundTax($amount, $taxes);
        } else {
            // Calculate tax-exclusive amount
            $result = $this->taxService->calculateCompoundTax($amount, $taxes);
        }

        return response()->json([
            'success' => true,
            'result' => $result,
            'formatted_result' => [
                'original_amount' => '$' . number_format($result['original_amount'], 2),
                'total_amount' => '$' . number_format($result['total_amount'], 2),
                'total_tax' => '$' . number_format($result['total_tax'], 2)
            ]
        ]);
    }

    public function report(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth());
        $endDate = $request->get('end_date', now()->endOfMonth());
        
        $taxReport = $this->taxService->getTaxReport($startDate, $endDate);
        $categoryTaxRates = $this->taxService->getTaxRatesByCategory();
        
        return view('taxes.report', compact('taxReport', 'categoryTaxRates', 'startDate', 'endDate'));
    }

    public function settings()
    {
        $activeTaxes = Tax::active()->count();
        $inactiveTaxes = Tax::where('is_active', false)->count();
        $categoryTaxRates = $this->taxService->getTaxRatesByCategory();
        
        return view('taxes.settings', compact('activeTaxes', 'inactiveTaxes', 'categoryTaxRates'));
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'tax_ids' => 'required|array',
            'tax_ids.*' => 'exists:taxes,id'
        ]);

        $taxes = Tax::whereIn('id', $request->tax_ids)->get();

        switch ($request->action) {
            case 'activate':
                $taxes->each(function ($tax) {
                    $tax->update(['is_active' => true]);
                });
                $message = 'Taxes activated successfully.';
                break;

            case 'deactivate':
                $taxes->each(function ($tax) {
                    $tax->update(['is_active' => false]);
                });
                $message = 'Taxes deactivated successfully.';
                break;

            case 'delete':
                foreach ($taxes as $tax) {
                    if (!$tax->products()->exists() && !$tax->categories()->exists()) {
                        $tax->delete();
                    }
                }
                $message = 'Unused taxes deleted successfully.';
                break;
        }

        return redirect()->back()->with('success', $message);
    }
}