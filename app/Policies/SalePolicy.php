<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view sales');
    }

    public function view(User $user, Sale $sale): bool
    {
        // Users can view their own sales or if they have permission
        return $user->id === $sale->user_id || $user->hasPermissionTo('view sales');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create sales');
    }

    public function update(User $user, Sale $sale): bool
    {
        // Only allow updates within 24 hours and if not finalized
        if ($sale->created_at->diffInHours(now()) > 24) {
            return false;
        }

        if ($sale->payment_status === 'paid' && !$user->hasRole(['admin', 'manager'])) {
            return false;
        }

        return $user->hasPermissionTo('update sales');
    }

    public function delete(User $user, Sale $sale): bool
    {
        // Only allow deletion within 1 hour and if not paid
        if ($sale->created_at->diffInHours(now()) > 1) {
            return false;
        }

        if ($sale->payment_status === 'paid') {
            return false;
        }

        return $user->hasPermissionTo('delete sales');
    }

    public function refund(User $user, Sale $sale): bool
    {
        if ($sale->payment_status !== 'paid') {
            return false;
        }

        return $user->hasPermissionTo('refund sales');
    }

    public function viewReports(User $user): bool
    {
        return $user->hasPermissionTo('view reports');
    }

    public function export(User $user): bool
    {
        return $user->hasPermissionTo('export data');
    }

    public function managePayments(User $user, Sale $sale): bool
    {
        return $user->hasPermissionTo('manage payments');
    }
}