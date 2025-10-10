<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class StoreController extends Controller
{
    public function index()
    {
        $stores = Store::orderBy('name')->paginate(10);
        return view('stores.index', compact('stores'));
    }

    public function create()
    {
        return view('stores.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:stores,code',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'manager_name' => 'nullable|string|max:255',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean',
            'is_default' => 'boolean'
        ]);

        $store = Store::create($validated);

        if ($validated['is_default'] ?? false) {
            $store->makeDefault();
        }

        return redirect()->route('stores.index')
            ->with('success', 'Store created successfully.');
    }

    public function show(Store $store)
    {
        return view('stores.show', compact('store'));
    }

    public function edit(Store $store)
    {
        return view('stores.edit', compact('store'));
    }

    public function update(Request $request, Store $store)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:stores,code,' . $store->id,
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'manager_name' => 'nullable|string|max:255',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean',
            'is_default' => 'boolean'
        ]);

        $store->update($validated);

        if ($validated['is_default'] ?? false) {
            $store->makeDefault();
        }

        return redirect()->route('stores.index')
            ->with('success', 'Store updated successfully.');
    }

    public function destroy(Store $store)
    {
        if ($store->is_default) {
            return redirect()->route('stores.index')
                ->with('error', 'Cannot delete the default store.');
        }

        $store->delete();

        return redirect()->route('stores.index')
            ->with('success', 'Store deleted successfully.');
    }

    public function toggleStatus(Store $store)
    {
        $store->update(['is_active' => !$store->is_active]);

        return redirect()->route('stores.index')
            ->with('success', 'Store status updated successfully.');
    }

    public function switchStore(Request $request)
    {
        $storeId = $request->input('store_id');
        $store = Store::findOrFail($storeId);

        if (!$store->is_active) {
            return response()->json(['error' => 'Store is not active'], 400);
        }

        Session::put('current_store_id', $storeId);

        return response()->json([
            'success' => true,
            'message' => 'Switched to ' . $store->name,
            'store' => $store
        ]);
    }

    public function getCurrentStore()
    {
        $storeId = Session::get('current_store_id');
        
        if ($storeId) {
            $store = Store::find($storeId);
            if ($store && $store->is_active) {
                return $store;
            }
        }

        // Return default store if no current store or store is inactive
        $defaultStore = Store::where('is_default', true)->first();
        if ($defaultStore) {
            Session::put('current_store_id', $defaultStore->id);
            return $defaultStore;
        }

        // Return first active store if no default
        $firstStore = Store::where('is_active', true)->first();
        if ($firstStore) {
            Session::put('current_store_id', $firstStore->id);
            return $firstStore;
        }

        return null;
    }
}
