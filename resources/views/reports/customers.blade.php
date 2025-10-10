@extends('layouts.admin')

@section('title', 'Customers')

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
                    <a class="nav-link active" href="{{ route('report.associates.customers') }}">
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
                <h2><i class="bi bi-people me-2"></i>Customer Report</h2>
            </div>

            <div class="row">
                <!-- Top Customers -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Top Customers by Spending</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>RANK</th>
                                            <th>CUSTOMER NAME</th>
                                            <th>EMAIL</th>
                                            <th>PHONE</th>
                                            <th>TOTAL SPENT</th>
                                            <th>STATUS</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($topCustomers as $index => $customer)
                                            <tr>
                                                <td>
                                                    <span class="badge bg-{{ $index < 3 ? 'warning' : 'secondary' }}">
                                                        #{{ $index + 1 }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <strong>{{ $customer->name }}</strong>
                                                </td>
                                                <td>{{ $customer->email ?? 'N/A' }}</td>
                                                <td>{{ $customer->phone ?? 'N/A' }}</td>
                                                <td>
                                                    <strong>${{ number_format($customer->total_spent, 2) }}</strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-{{ $customer->is_active ? 'success' : 'danger' }}">
                                                        {{ $customer->is_active ? 'Active' : 'Inactive' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <i class="bi bi-people display-4 text-muted"></i>
                                                    <p class="text-muted mt-2">No customers found</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Growth Chart -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Customer Growth (Last 12 Months)</h5>
                        </div>
                        <div class="card-body">
                            @if($customerGrowth->count() > 0)
                                <canvas id="customerGrowthChart" width="400" height="300"></canvas>
                            @else
                                <div class="text-center py-4">
                                    <i class="bi bi-graph-up display-4 text-muted"></i>
                                    <p class="text-muted mt-2">No growth data available</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Statistics -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-people display-4 text-primary"></i>
                            <h3 class="mt-2">{{ $topCustomers->count() }}</h3>
                            <p class="text-muted">Total Customers</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-person-check display-4 text-success"></i>
                            <h3 class="mt-2">{{ $topCustomers->where('is_active', true)->count() }}</h3>
                            <p class="text-muted">Active Customers</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-currency-dollar display-4 text-warning"></i>
                            <h3 class="mt-2">${{ number_format($topCustomers->sum('total_spent'), 2) }}</h3>
                            <p class="text-muted">Total Revenue</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-graph-up display-4 text-info"></i>
                            <h3 class="mt-2">${{ $topCustomers->count() > 0 ? number_format($topCustomers->sum('total_spent') / $topCustomers->count(), 2) : '0.00' }}</h3>
                            <p class="text-muted">Average Spending</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($customerGrowth->count() > 0)
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('customerGrowthChart').getContext('2d');
const customerGrowthChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: {!! json_encode($customerGrowth->pluck('month')) !!},
        datasets: [{
            label: 'New Customers',
            data: {!! json_encode($customerGrowth->pluck('new_customers')) !!},
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>
@endif
@endsection