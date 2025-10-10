@extends('layouts.admin')

@section('title', 'Stock-Location')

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
                    <a class="nav-link" href="{{ route('report.stock.alerts') }}">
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
                    <a class="nav-link active" href="{{ route('report.stock.location') }}">
                        <i class="bi bi-geo-alt me-2"></i>Stock Location Report
                    </a>
                </nav>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-geo-alt me-2"></i>Stock Location Report</h2>
            </div>

            <div class="card">
                <div class="card-body">
                    <!-- Search -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search products..." id="searchInput" value="{{ request('search') }}">
                                <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-8 text-end">
                            <select class="form-select d-inline-block" style="width: auto;" onchange="changePerPage(this.value)">
                                <option value="5" {{ request('per_page') == 5 ? 'selected' : '' }}>5</option>
                                <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10</option>
                                <option value="15" {{ request('per_page') == 15 ? 'selected' : '' }}>15</option>
                                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20</option>
                            </select>
                        </div>
                    </div>

                    <!-- Stock Location Table -->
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
                                    <th>STOCK VALUE</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stockByLocation as $product)
                                    <tr>
                                        <td>
                                            <strong>{{ $product->name }}</strong>
                                            @if($product->description)
                                                <br><small class="text-muted">{{ Str::limit($product->description, 50) }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $product->sku }}</td>
                                        <td>{{ $product->category->name ?? 'N/A' }}</td>
                                        <td>{{ $product->supplier->name ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge bg-{{ $product->stock_quantity <= $product->min_stock_level ? 'warning' : 'success' }}">
                                                {{ $product->stock_quantity }}
                                            </span>
                                        </td>
                                        <td>{{ $product->min_stock_level }}</td>
                                        <td>
                                            <strong>${{ number_format($product->stock_quantity * $product->cost, 2) }}</strong>
                                        </td>
                                        <td>
                                            @if($product->stock_quantity == 0)
                                                <span class="badge bg-danger">Out of Stock</span>
                                            @elseif($product->stock_quantity <= $product->min_stock_level)
                                                <span class="badge bg-warning">Low Stock</span>
                                            @else
                                                <span class="badge bg-success">In Stock</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="bi bi-box display-4 text-muted"></i>
                                            <p class="text-muted mt-2">No products found</p>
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
                                Showing {{ $stockByLocation->firstItem() ?? 0 }} to {{ $stockByLocation->lastItem() ?? 0 }} of {{ $stockByLocation->total() }} results
                            </p>
                        </div>
                        <div>
                            {{ $stockByLocation->appends(request()->query())->links() }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stock Summary -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-box display-4 text-primary"></i>
                            <h3 class="mt-2">{{ $stockByLocation->total() }}</h3>
                            <p class="text-muted">Total Products</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-check-circle display-4 text-success"></i>
                            <h3 class="mt-2">{{ $stockByLocation->where('stock_quantity', '>', 0)->count() }}</h3>
                            <p class="text-muted">In Stock</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-exclamation-triangle display-4 text-warning"></i>
                            <h3 class="mt-2">{{ $stockByLocation->filter(function($product) { return $product->stock_quantity <= $product->min_stock_level && $product->stock_quantity > 0; })->count() }}</h3>
                            <p class="text-muted">Low Stock</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-x-circle display-4 text-danger"></i>
                            <h3 class="mt-2">{{ $stockByLocation->where('stock_quantity', 0)->count() }}</h3>
                            <p class="text-muted">Out of Stock</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Stock Value -->
            <div class="row mt-3">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <h4 class="text-primary">Total Stock Value</h4>
                            <h2 class="text-success">
                                ${{ number_format($stockByLocation->sum(function($product) { return $product->stock_quantity * $product->cost; }), 2) }}
                            </h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('searchBtn').addEventListener('click', function() {
    const searchValue = document.getElementById('searchInput').value;
    const url = new URL(window.location);
    if (searchValue) {
        url.searchParams.set('search', searchValue);
    } else {
        url.searchParams.delete('search');
    }
    window.location = url;
});

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('searchBtn').click();
    }
});

function changePerPage(value) {
    const url = new URL(window.location);
    url.searchParams.set('per_page', value);
    window.location = url;
}
</script>
@endsection