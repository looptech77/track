@extends('layouts.admin')

@section('title', 'Show')

@section('content')
<div>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Product Details</h5>
                    <div>
                        <a href="{{ route('products.edit', $product) }}" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">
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
                                    <td>{{ $product->name }}</td>
                                </tr>
                                <tr>
                                    <th>SKU:</th>
                                    <td><code>{{ $product->sku }}</code></td>
                                </tr>
                                <tr>
                                    <th>Category:</th>
                                    <td>
                                        <span class="badge bg-info">{{ $product->category->name }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Supplier:</th>
                                    <td>
                                        @if($product->supplier)
                                            {{ $product->supplier->name }}
                                        @else
                                            <span class="text-muted">Not assigned</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Selling Price:</th>
                                    <td><strong>${{ number_format($product->price, 2) }}</strong></td>
                                </tr>
                                <tr>
                                    <th>Cost Price:</th>
                                    <td>
                                        @if($product->cost)
                                            ${{ number_format($product->cost, 2) }}
                                        @else
                                            <span class="text-muted">Not set</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Stock Quantity:</th>
                                    <td>
                                        <span class="badge {{ $product->stock_quantity <= $product->min_stock_level ? 'bg-danger' : 'bg-success' }}">
                                            {{ $product->stock_quantity }} units
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Min Stock Level:</th>
                                    <td>{{ $product->min_stock_level }} units</td>
                                </tr>
                                <tr>
                                    <th>Track Stock:</th>
                                    <td>
                                        @if($product->track_stock)
                                            <span class="badge bg-success">Yes</span>
                                        @else
                                            <span class="badge bg-secondary">No</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        @if($product->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Created:</th>
                                    <td>{{ $product->created_at->format('M d, Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>Updated:</th>
                                    <td>{{ $product->updated_at->format('M d, Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if($product->description)
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6>Description:</h6>
                                <p class="text-muted">{{ $product->description }}</p>
                            </div>
                        </div>
                    @endif

                    @if($product->saleItems && $product->saleItems->count() > 0)
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6>Recent Sales:</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Sale ID</th>
                                                <th>Date</th>
                                                <th>Quantity</th>
                                                <th>Unit Price</th>
                                                <th>Total</th>
                                                <th>Customer</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($product->saleItems->take(10) as $saleItem)
                                                <tr>
                                                    <td>
                                                        <a href="{{ route('sales.show', $saleItem->sale) }}" class="text-decoration-none">
                                                            #{{ $saleItem->sale->id }}
                                                        </a>
                                                    </td>
                                                    <td>{{ $saleItem->sale->created_at->format('M d, Y') }}</td>
                                                    <td>{{ $saleItem->quantity }}</td>
                                                    <td>${{ number_format($saleItem->unit_price, 2) }}</td>
                                                    <td>${{ number_format($saleItem->total_price, 2) }}</td>
                                                    <td>
                                                        @if($saleItem->sale->customer)
                                                            {{ $saleItem->sale->customer->name }}
                                                        @else
                                                            <span class="text-muted">Walk-in</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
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