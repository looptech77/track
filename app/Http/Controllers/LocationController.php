<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $query = Location::with('store');
        
        // Filter by current store if store context is available
        if (session('current_store_id')) {
            $query->forStore(session('current_store_id'));
        }
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('country', 'like', "%{$search}%");
            });
        }
        
        $locations = $query->orderBy('name')->paginate(10);
        
        return view('locations.index', compact('locations'));
    }

    public function create()
    {
        $stores = Store::active()->orderBy('name')->get();
        return view('locations.create', compact('stores'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'store_id' => 'required|exists:stores,id',
        ]);

        Location::create($request->all());

        return redirect()->route('locations.index')
                        ->with('success', 'Location created successfully.');
    }

    public function show(Location $location)
    {
        $location->load('store');
        return view('locations.show', compact('location'));
    }

    public function edit(Location $location)
    {
        $stores = Store::active()->orderBy('name')->get();
        return view('locations.edit', compact('location', 'stores'));
    }

    public function update(Request $request, Location $location)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'store_id' => 'required|exists:stores,id',
        ]);

        $location->update($request->all());

        return redirect()->route('locations.index')
                        ->with('success', 'Location updated successfully.');
    }

    public function destroy(Location $location)
    {
        try {
            $location->delete();
            return redirect()->route('locations.index')
                            ->with('success', 'Location deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('locations.index')
                            ->with('error', 'Cannot delete location. It may be associated with stock transfers or adjustments.');
        }
    }

    public function toggleStatus(Location $location)
    {
        $location->update(['is_active' => !$location->is_active]);
        
        $status = $location->is_active ? 'activated' : 'deactivated';
        return redirect()->route('locations.index')
                        ->with('success', "Location {$status} successfully.");
    }
}
