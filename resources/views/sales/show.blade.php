@extends('layouts.admin')

@section('title', 'Show')

@section('content')
<div>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Sale Details - #{{ $sale->id }}</h5>
                    <div>
                        <a href="{{ route('pos.receipt', $sale) }}" class="btn btn-info btn-sm" target="_blank">
                            <i class="bi bi-printer"></i> Print Receipt
                        </a>
                        @can('refund', $sale)
                            @if($sale->status !== 'refunded')
                                <form action="{{ route('sales.refund', $sale) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Are you sure you want to refund this sale?')">
                                        <i class="bi bi-arrow-counterclockwise"></i> Refund
                                    </button>
                                </form>
                            @endif
                        @endcan
                        <a href="{{ route('sales.index') }}" class="btn btn-secondary btn-sm">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Sale ID:</th>
                                    <td>#{{ $sale->id }}</td>
                                </tr>
                                <tr>
                                    <th>Date:</th>
                                    <td>{{ $sale->created_at->format('M d, Y H:i:s') }}</td>
                                </tr>
                                <tr>
                                    <th>Customer:</th>
                                    <td>
                                        @if($sale->customer)
                                            <a href="{{ route('customers.show', $sale->customer) }}" class="text-decoration-none">
                                                {{ $sale->customer->name }}
                                            </a>
                                        @else
                                            <span class="text-muted">Walk-in Customer</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Cashier:</th>
                                    <td>{{ $sale->user->name }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Status:</th>
                                    <td>
                                        @if($sale->status === 'completed')
                                            <span class="badge bg-success">Completed</span>
                                        @elseif($sale->status === 'refunded')
                                            <span class="badge bg-danger">Refunded</span>
                                        @else
                                            <span class="badge bg-warning">{{ ucfirst($sale->status) }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Payment Method:</th>
                                    <td>
                                        <span class="badge bg-secondary">{{ ucfirst($sale->payment_method) }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Total Items:</th>
                                    <td>{{ $sale->saleItems->sum('quantity') }} items</td>
                                </tr>
                                <tr>
                                    <th>Total Amount:</th>
                                    <td><strong>${{ number_format($sale->total_amount, 2) }}</strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-12">
                            <h6>Sale Items:</h6>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>SKU</th>
                                            <th>Quantity</th>
                                            <th>Unit Price</th>
                                            <th>Total Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sale->saleItems as $item)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('products.show', $item->product) }}" class="text-decoration-none">
                                                        {{ $item->product->name }}
                                                    </a>
                                                </td>
                                                <td><code>{{ $item->product->sku }}</code></td>
                                                <td>{{ $item->quantity }}</td>
                                                <td>${{ number_format($item->unit_price, 2) }}</td>
                                                <td>${{ number_format($item->total_price, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3">Subtotal:</th>
                                            <th colspan="2">${{ number_format($sale->subtotal, 2) }}</th>
                                        </tr>
                                        @if($sale->tax_amount > 0)
                                            <tr>
                                                <th colspan="3">Tax ({{ $sale->tax_rate }}%):</th>
                                                <th colspan="2">${{ number_format($sale->tax_amount, 2) }}</th>
                                            </tr>
                                        @endif
                                        @if($sale->discount_amount > 0)
                                            <tr>
                                                <th colspan="3">Discount:</th>
                                                <th colspan="2">-${{ number_format($sale->discount_amount, 2) }}</th>
                                            </tr>
                                        @endif
                                        <tr class="table-active">
                                            <th colspan="3">Total:</th>
                                            <th colspan="2"><strong>${{ number_format($sale->total_amount, 2) }}</strong></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    @if($sale->notes)
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6>Notes:</h6>
                                <p class="text-muted">{{ $sale->notes }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection