@extends('layouts.admin')

@section('title', 'Show')

@section('content')
<div>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Customer Details</h5>
                    <div>
                        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <a href="{{ route('customers.index') }}" class="btn btn-secondary btn-sm">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Name:</th>
                                    <td>{{ $customer->name }}</td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td>
                                        @if($customer->email)
                                            <a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>
                                        @else
                                            <span class="text-muted">Not provided</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td>
                                        @if($customer->phone)
                                            <a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a>
                                        @else
                                            <span class="text-muted">Not provided</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        @if($customer->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Total Sales:</th>
                                    <td>
                                        <strong>${{ number_format($customer->sales->sum('total_amount'), 2) }}</strong>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Total Orders:</th>
                                    <td>
                                        <span class="badge bg-info">{{ $customer->sales->count() }} orders</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Created:</th>
                                    <td>{{ $customer->created_at->format('M d, Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>Updated:</th>
                                    <td>{{ $customer->updated_at->format('M d, Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if($customer->address)
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6>Address:</h6>
                                <p class="text-muted">{{ $customer->address }}</p>
                            </div>
                        </div>
                    @endif

                    @if($customer->sales && $customer->sales->count() > 0)
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6>Recent Orders:</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Order ID</th>
                                                <th>Date</th>
                                                <th>Items</th>
                                                <th>Total Amount</th>
                                                <th>Payment Method</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($customer->sales->take(10) as $sale)
                                                <tr>
                                                    <td>
                                                        <a href="{{ route('sales.show', $sale) }}" class="text-decoration-none">
                                                            #{{ $sale->id }}
                                                        </a>
                                                    </td>
                                                    <td>{{ $sale->created_at->format('M d, Y H:i') }}</td>
                                                    <td>{{ $sale->saleItems->count() }} items</td>
                                                    <td>${{ number_format($sale->total_amount, 2) }}</td>
                                                    <td>
                                                        <span class="badge bg-secondary">{{ ucfirst($sale->payment_method) }}</span>
                                                    </td>
                                                    <td>
                                                        @if($sale->status === 'completed')
                                                            <span class="badge bg-success">Completed</span>
                                                        @elseif($sale->status === 'refunded')
                                                            <span class="badge bg-danger">Refunded</span>
                                                        @else
                                                            <span class="badge bg-warning">{{ ucfirst($sale->status) }}</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> No orders found for this customer.
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection