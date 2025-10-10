<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StoreContextMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            // Get current store from session or default store
            $currentStoreId = session('current_store_id');
            
            if (!$currentStoreId) {
                // Get default store
                $defaultStore = \App\Models\Store::where('is_default', true)->first();
                if ($defaultStore) {
                    session(['current_store_id' => $defaultStore->id]);
                    $currentStoreId = $defaultStore->id;
                }
            }
            
            // Verify store exists and is active
            if ($currentStoreId) {
                $store = \App\Models\Store::where('id', $currentStoreId)
                    ->where('is_active', true)
                    ->first();
                
                if (!$store) {
                    // Store doesn't exist or is inactive, reset to default
                    $defaultStore = \App\Models\Store::where('is_default', true)->first();
                    if ($defaultStore) {
                        session(['current_store_id' => $defaultStore->id]);
                    } else {
                        session()->forget('current_store_id');
                    }
                }
            }
            
            // Share current store with all views
            $currentStore = null;
            if (session('current_store_id')) {
                $currentStore = \App\Models\Store::find(session('current_store_id'));
            }
            
            view()->share('currentStore', $currentStore);
        }
        
        return $next($request);
    }
}
