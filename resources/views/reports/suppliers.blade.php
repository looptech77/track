@extends('layouts.admin')

@section('title', 'Suppliers')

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
                    <a class="nav-link active" href="{{ route('report.associates.suppliers') }}">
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
                <h2><i class="bi bi-truck me-2"></i>Supplier Report</h2>
            </div>

            <div class="card">
                <div class="card-body">
                    <!-- Search and Filters -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search suppliers..." id="searchInput" value="{{ request('search') }}">
                                <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" onchange="filterByStatus(this.value)">
                                <option value="all" {{ request('status') == 'all' ? 'selected' : '' }}>All Status</option>
                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-6 text-end">
                            <select class="form-select d-inline-block" style="width: auto;" onchange="changePerPage(this.value)">
                                <option value="5" {{ request('per_page') == 5 ? 'selected' : '' }}>5</option>
                                <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10</option>
                                <option value="15" {{ request('per_page') == 15 ? 'selected' : '' }}>15</option>
                                <option value="20" {{ request('per_page') == 20 ? 'selected' : '' }}>20</option>
                            </select>
                        </div>
                    </div>

                    <!-- Suppliers Table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>SUPPLIER NAME</th>
                                    <th>CONTACT PERSON</th>
                                    <th>EMAIL</th>
                                    <th>PHONE</th>
                                    <th>PRODUCTS COUNT</th>
                                    <th>STATUS</th>
                                    <th>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($suppliers as $supplier)
                                    <tr>
                                        <td>
                                            <strong>{{ $supplier->name }}</strong>
                                            @if($supplier->address)
                                                <br><small class="text-muted">{{ $supplier->address }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $supplier->contact_person ?? 'N/A' }}</td>
                                        <td>{{ $supplier->email ?? 'N/A' }}</td>
                                        <td>{{ $supplier->phone ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge bg-info">{{ $supplier->products_count }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $supplier->is_active ? 'success' : 'danger' }}">
                                                {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                                    <i class="bi bi-three-dots"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="#">View Details</a></li>
                                                    <li><a class="dropdown-item" href="#">View Products</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="bi bi-truck display-4 text-muted"></i>
                                            <p class="text-muted mt-2">No suppliers found</p>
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
                                Showing {{ $suppliers->firstItem() ?? 0 }} to {{ $suppliers->lastItem() ?? 0 }} of {{ $suppliers->total() }} results
                            </p>
                        </div>
                        <div>
                            {{ $suppliers->appends(request()->query())->links() }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Supplier Statistics -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-truck display-4 text-primary"></i>
                            <h3 class="mt-2">{{ $suppliers->total() }}</h3>
                            <p class="text-muted">Total Suppliers</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-check-circle display-4 text-success"></i>
                            <h3 class="mt-2">{{ $suppliers->where('is_active', true)->count() }}</h3>
                            <p class="text-muted">Active Suppliers</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-box display-4 text-warning"></i>
                            <h3 class="mt-2">{{ $suppliers->sum('products_count') }}</h3>
                            <p class="text-muted">Total Products</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-graph-up display-4 text-info"></i>
                            <h3 class="mt-2">{{ $suppliers->count() > 0 ? number_format($suppliers->sum('products_count') / $suppliers->count(), 1) : '0' }}</h3>
                            <p class="text-muted">Avg Products/Supplier</p>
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

function filterByStatus(status) {
    const url = new URL(window.location);
    if (status !== 'all') {
        url.searchParams.set('status', status);
    } else {
        url.searchParams.delete('status');
    }
    window.location = url;
}
</script>
@endsection