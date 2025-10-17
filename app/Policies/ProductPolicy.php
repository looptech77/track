<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view products');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->hasPermissionTo('view products');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create products');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasPermissionTo('update products');
    }

    public function delete(User $user, Product $product): bool
    {
        // Prevent deletion if product has sales or purchase orders
        if ($product->saleItems()->exists() || $product->purchaseOrderItems()->exists()) {
            return false;
        }
        
        return $user->hasPermissionTo('delete products');
    }

    public function restore(User $user, Product $product): bool
    {
        return $user->hasPermissionTo('restore products');
    }

    public function forceDelete(User $user, Product $product): bool
    {
        return $user->hasRole('super-admin');
    }

    public function manageStock(User $user, Product $product): bool
    {
        return $user->hasPermissionTo('manage stock');
    }

    public function viewReports(User $user): bool
    {
        return $user->hasPermissionTo('view reports');
    }

    public function export(User $user): bool
    {
        return $user->hasPermissionTo('export data');
    }

    public function import(User $user): bool
    {
        return $user->hasPermissionTo('import data');
    }
}