@extends('layouts.admin')

@section('title', 'User Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">User Details</h1>
                    <p class="text-muted">View user information and activity</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-primary">
                        <i class="bi bi-pencil me-2"></i>Edit User
                    </a>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-2"></i>Back to Users
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <div class="avatar-xl bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                                <span class="text-white fw-bold fs-2">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                            </div>
                            <h4 class="mb-1">{{ $user->name }}</h4>
                            <p class="text-muted mb-3">{{ $user->email }}</p>
                            
                            @php
                                $roleColors = [
                                    'admin' => 'danger',
                                    'manager' => 'warning',
                                    'cashier' => 'info'
                                ];
                                $roleColor = $roleColors[$user->role] ?? 'secondary';
                            @endphp
                            <span class="badge bg-{{ $roleColor }} fs-6 px-3 py-2 mb-3">{{ ucfirst($user->role) }}</span>
                            
                            @if($user->is_active)
                                <div class="badge bg-success mb-3">Active</div>
                            @else
                                <div class="badge bg-secondary mb-3">Inactive</div>
                            @endif

                            <div class="row text-center mt-4">
                                <div class="col-6">
                                    <div class="border-end">
                                        <h5 class="mb-0">{{ $user->sales->count() }}</h5>
                                        <small class="text-muted">Total Sales</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <h5 class="mb-0">${{ number_format($user->sales->sum('total_amount'), 2) }}</h5>
                                    <small class="text-muted">Sales Value</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Account Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label text-muted">User ID</label>
                                <div class="fw-medium">{{ $user->id }}</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Email</label>
                                <div class="fw-medium">{{ $user->email }}</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Role</label>
                                <div class="fw-medium">{{ ucfirst($user->role) }}</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Store</label>
                                <div class="fw-medium">
                                    @if($user->store)
                                        {{ $user->store->name }}
                                    @else
                                        No Store (All Stores)
                                    @endif
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Status</label>
                                <div class="fw-medium">
                                    @if($user->is_active)
                                        <span class="text-success">Active</span>
                                    @else
                                        <span class="text-danger">Inactive</span>
                                    @endif
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Created</label>
                                <div class="fw-medium">{{ $user->created_at->format('M j, Y g:i A') }}</div>
                            </div>
                            <div class="mb-0">
                                <label class="form-label text-muted">Last Updated</label>
                                <div class="fw-medium">{{ $user->updated_at->format('M j, Y g:i A') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Recent Sales Activity</h5>
                        </div>
                        <div class="card-body">
                            @if($user->sales->count() > 0)
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Sale ID</th>
                                                <th>Customer</th>
                                                <th>Items</th>
                                                <th>Total</th>
                                                <th>Date</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($user->sales->take(10) as $sale)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('sales.show', $sale) }}" class="text-primary fw-medium">
                                                        #{{ $sale->id }}
                                                    </a>
                                                </td>
                                                <td>
                                                    @if($sale->customer)
                                                        {{ $sale->customer->name }}
                                                    @else
                                                        Walk-in Customer
                                                    @endif
                                                </td>
                                                <td>{{ $sale->items->count() }} items</td>
                                                <td class="fw-medium">${{ number_format($sale->total_amount, 2) }}</td>
                                                <td>{{ $sale->created_at->format('M j, Y') }}</td>
                                                <td>
                                                    <span class="badge bg-success">Completed</span>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                
                                @if($user->sales->count() > 10)
                                <div class="text-center mt-3">
                                    <a href="{{ route('sales.index', ['user' => $user->id]) }}" class="btn btn-outline-primary">
                                        View All Sales
                                    </a>
                                </div>
                                @endif
                            @else
                                <div class="text-center py-4">
                                    <i class="bi bi-receipt fs-1 text-muted d-block mb-2"></i>
                                    <p class="text-muted">No sales activity yet</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Role Permissions</h5>
                        </div>
                        <div class="card-body">
                            @if($user->isAdmin())
                                <div class="alert alert-danger">
                                    <h6 class="alert-heading">Administrator Access</h6>
                                    <ul class="mb-0">
                                        <li>Full system access and control</li>
                                        <li>Manage all users and their roles</li>
                                        <li>Access system settings and configuration</li>
                                        <li>View all reports and analytics</li>
                                        <li>Manage stores and locations</li>
                                    </ul>
                                </div>
                            @elseif($user->isManager())
                                <div class="alert alert-warning">
                                    <h6 class="alert-heading">Manager Access</h6>
                                    <ul class="mb-0">
                                        <li>Manage products and inventory</li>
                                        <li>View sales reports and analytics</li>
                                        <li>Manage customers and suppliers</li>
                                        <li>Store operations and management</li>
                                        <li>Process refunds and adjustments</li>
                                    </ul>
                                </div>
                            @elseif($user->isCashier())
                                <div class="alert alert-info">
                                    <h6 class="alert-heading">Cashier Access</h6>
                                    <ul class="mb-0">
                                        <li>Process sales and transactions</li>
                                        <li>View product catalog</li>
                                        <li>Basic customer management</li>
                                        <li>View limited sales reports</li>
                                        <li>Handle returns (with approval)</li>
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-xl {
    width: 80px;
    height: 80px;
}
</style>
@endsection