@extends('layouts.admin')

@section('title', 'Stockins')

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
                    <a class="nav-link active" href="{{ route('report.stockins') }}">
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
                <h2><i class="bi bi-box-arrow-in-down me-2"></i>StockIn Report</h2>
            </div>

            <div class="card">
                <div class="card-body">
                    <!-- Search and Filters -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search" id="searchInput" value="{{ request('search') }}">
                                <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary dropdown-toggle w-100" type="button" id="filtersDropdown" data-bs-toggle="dropdown">
                                    <i class="bi bi-funnel me-1"></i>Filters
                                </button>
                                <div class="dropdown-menu p-3" style="min-width: 300px;">
                                    <form method="GET" action="{{ route('report.stockins') }}" id="filterForm">
                                        <div class="mb-3">
                                            <label class="form-label">Supplier</label>
                                            <select class="form-select" name="supplier_id">
                                                <option value="all">All</option>
                                                @foreach($suppliers as $supplier)
                                                    <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                                        {{ $supplier->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Start Date</label>
                                            <input type="date" class="form-control" name="start_date" value="{{ request('start_date') }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">End Date</label>
                                            <input type="date" class="form-control" name="end_date" value="{{ request('end_date') }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select class="form-select" name="status">
                                                <option value="all">All</option>
                                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                                <option value="received" {{ request('status') == 'received' ? 'selected' : '' }}>Received</option>
                                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                                        <a href="{{ route('report.stockins') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                                    </form>
                                </div>
                            </div>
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

                    <!-- StockIns Table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>DATE</th>
                                    <th>REFERENCE</th>
                                    <th>SUPPLIER</th>
                                    <th>TOTAL AMOUNT</th>
                                    <th>STATUS</th>
                                    <th>RECEIVED BY</th>
                                    <th>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stockins as $stockin)
                                    <tr>
                                        <td>{{ $stockin->created_at->format('d M Y') }}</td>
                                        <td>{{ $stockin->reference_number }}</td>
                                        <td>{{ $stockin->supplier->name ?? 'N/A' }}</td>
                                        <td>${{ number_format($stockin->total_amount, 2) }}</td>
                                        <td>
                                            <span class="badge bg-{{ $stockin->status === 'received' ? 'success' : ($stockin->status === 'cancelled' ? 'danger' : 'warning') }}">
                                                {{ ucfirst($stockin->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $stockin->user->name }}</td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                                    <i class="bi bi-three-dots"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="#">View Details</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="bi bi-inbox display-4 text-muted"></i>
                                            <p class="text-muted mt-2">No stock-in records found</p>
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
                                Showing {{ $stockins->firstItem() ?? 0 }} to {{ $stockins->lastItem() ?? 0 }} of {{ $stockins->total() }} results
                            </p>
                        </div>
                        <div>
                            {{ $stockins->appends(request()->query())->links() }}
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