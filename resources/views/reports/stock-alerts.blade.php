@extends('layouts.admin')

@section('title', 'Stock-Alerts')

@section('content')
<div>
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-2 sidebar p-3 d-none">
            <div class="d-flex flex-column">
                <h5 class="text-white mb-4">
                    <i class="bi bi-graph-up me-2"></i>Reports
                </h5>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="{{ route('report.stock.alerts') }}">
                        <i class="bi bi-exclamation-triangle me-2"></i>Product Quantity Alerts
                    </a>
                    <a class="nav-link" href="{{ route('report.sales') }}">
                        <i class="bi bi-graph-up me-2"></i>Sales Report
                    </a>
                    <a class="nav-link" href="{{ route('report.stockins') }}">
                        <i class="bi bi-box-arrow-in-down me-2"></i>StockIn Report
                    </a>
                    <a class="nav-link" href="{{ route('report.associates.customers') }}">
                        <i class="bi bi-people me-2"></i>Customer Report
                    </a>
                    <a class="nav-link" href="{{ route('report.associates.suppliers') }}">
                        <i class="bi bi-truck me-2"></i>Supplier Report
                    </a>
                    <a class="nav-link" href="{{ route('report.stock.location') }}">
                        <i class="bi bi-geo-alt me-2"></i>Stock Location Report
                    </a>
                </nav>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-exclamation-triangle me-2"></i>Product Quantity Alerts</h2>
            </div>

            <div class="card">
                <div class="card-body">
                    @if($lowStockProducts->count() > 0)
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>{{ $lowStockProducts->total() }}</strong> products are running low on stock!
                        </div>
                    @endif

                    <!-- Products Table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>PRODUCT NAME</th>
                                    <th>SKU</th>
                                    <th>CATEGORY</th>
                                    <th>SUPPLIER</th>
                                    <th>CURRENT STOCK</th>
                                    <th>MIN LEVEL</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($lowStockProducts as $product)
                                    <tr>
                                        <td>
                                            <strong>{{ $product->name }}</strong>
                                        </td>
                                        <td>{{ $product->sku }}</td>
                                        <td>{{ $product->category->name ?? 'N/A' }}</td>
                                        <td>{{ $product->supplier->name ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge bg-{{ $product->stock_quantity == 0 ? 'danger' : 'warning' }}">
                                                {{ $product->stock_quantity }}
                                            </span>
                                        </td>
                                        <td>{{ $product->min_stock_level }}</td>
                                        <td>
                                            @if($product->stock_quantity == 0)
                                                <span class="badge bg-danger">Out of Stock</span>
                                            @else
                                                <span class="badge bg-warning">Low Stock</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="bi bi-check-circle display-4 text-success"></i>
                                            <p class="text-muted mt-2">All products are well stocked!</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div>
                            <p class="text-muted mb-0">
                                Showing {{ $lowStockProducts->firstItem() ?? 0 }} to {{ $lowStockProducts->lastItem() ?? 0 }} of {{ $lowStockProducts->total() }} results
                            </p>
                        </div>
                        <div>
                            {{ $lowStockProducts->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection