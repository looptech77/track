@extends('layouts.admin')

@section('title', 'Store Details')

@section('content')
<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-shop me-2"></i>Store Details: {{ $store->name }}
                    </h5>
                    <div>
                        <a href="{{ route('stores.edit', $store) }}" class="btn btn-primary">
                            <i class="bi bi-pencil me-1"></i>Edit Store
                        </a>
                        <a href="{{ route('stores.index') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Back to Stores
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Basic Information</h6>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold" width="30%">Store Code:</td>
                                    <td><span class="badge bg-secondary">{{ $store->code }}</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Store Name:</td>
                                    <td>{{ $store->name }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Manager:</td>
                                    <td>{{ $store->manager_name ?? 'Not assigned' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Tax Rate:</td>
                                    <td>{{ number_format($store->tax_rate, 2) }}%</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Status:</td>
                                    <td>
                                        @if($store->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Inactive</span>
                                        @endif
                                        @if($store->is_default)
                                            <span class="badge bg-primary ms-1">Default</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Contact Information</h6>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold" width="30%">Address:</td>
                                    <td>
                                        @if($store->full_address)
                                            {{ $store->full_address }}
                                        @else
                                            <span class="text-muted">Not specified</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Phone:</td>
                                    <td>
                                        @if($store->phone)
                                            <a href="tel:{{ $store->phone }}">{{ $store->phone }}</a>
                                        @else
                                            <span class="text-muted">Not specified</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Email:</td>
                                    <td>
                                        @if($store->email)
                                            <a href="mailto:{{ $store->email }}">{{ $store->email }}</a>
                                        @else
                                            <span class="text-muted">Not specified</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Created:</td>
                                    <td>{{ $store->created_at->format('M d, Y') }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Last Updated:</td>
                                    <td>{{ $store->updated_at->format('M d, Y') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-12">
                            <h6 class="text-muted mb-3">Store Statistics</h6>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="card bg-primary text-white">
                                        <div class="card-body text-center">
                                            <i class="bi bi-box-seam fs-1"></i>
                                            <h4>{{ $store->products()->count() }}</h4>
                                            <p class="mb-0">Products</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-success text-white">
                                        <div class="card-body text-center">
                                            <i class="bi bi-people fs-1"></i>
                                            <h4>{{ $store->customers()->count() }}</h4>
                                            <p class="mb-0">Customers</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-info text-white">
                                        <div class="card-body text-center">
                                            <i class="bi bi-receipt fs-1"></i>
                                            <h4>{{ $store->sales()->count() }}</h4>
                                            <p class="mb-0">Sales</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-warning text-white">
                                        <div class="card-body text-center">
                                            <i class="bi bi-person-badge fs-1"></i>
                                            <h4>{{ $store->users()->count() }}</h4>
                                            <p class="mb-0">Staff</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection