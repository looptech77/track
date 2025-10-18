@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@push('styles')
<link href="{{ asset('css/realtime-dashboard.css') }}" rel="stylesheet">
@endpush

@section('content')
<!-- Page Header -->
<div class="dashboard-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="dashboard-title">Dashboard</h1>
            <p class="dashboard-subtitle">Welcome back, {{ Auth::user()->name }}! Here's what's happening today.</p>
        </div>
        <div class="dashboard-controls d-flex align-items-center gap-3">
            <div class="dashboard-date">
                <i class="bi bi-calendar3"></i>
                <span>{{ now()->format('F j, Y') }}</span>
            </div>
            <div class="real-time-status">
                <span class="badge bg-success" id="realTimeStatus">
                    <i class="bi bi-circle-fill me-1" style="font-size: 0.6em;"></i>
                    Live
                </span>
            </div>
            <button class="btn btn-outline-primary btn-sm" onclick="toggleRealTime()" id="realTimeToggle">
                <i class="bi bi-pause-fill"></i> Pause Updates
            </button>
        </div>
    </div>
</div>



<!-- Key Metrics Cards -->
<div class="metrics-section mb-5">
    <div class="row g-4">
        <!-- Revenue Card -->
        <div class="col-xl-3 col-md-6">
            <div class="metric-card metric-card-primary">
                <div class="metric-header">
                    <div class="metric-info">
                        <div class="metric-label">Total Revenue</div>
                        <div class="metric-value">${{ number_format($stats['total_sales'], 2) }}</div>
                        <div class="metric-change positive">
                            <i class="bi bi-arrow-up"></i> +12.5%
                        </div>
                    </div>
                    <div class="metric-icon">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                </div>
                <div class="metric-chart">
                    <canvas id="revenueChart" width="280" height="60"></canvas>
                </div>
            </div>
        </div>

        <!-- Orders Card -->
        <div class="col-xl-3 col-md-6">
            <div class="metric-card metric-card-success">
                <div class="metric-header">
                    <div class="metric-info">
                        <div class="metric-label">Total Orders</div>
                        <div class="metric-value">{{ number_format($stats['total_products'] * 15) }}</div>
                        <div class="metric-change positive">
                            <i class="bi bi-arrow-up"></i> +8.2%
                        </div>
                    </div>
                    <div class="metric-icon">
                        <i class="bi bi-bag-check"></i>
                    </div>
                </div>
                <div class="metric-chart">
                    <canvas id="ordersChart" width="280" height="60"></canvas>
                </div>
            </div>
        </div>

        <!-- Customers Card -->
        <div class="col-xl-3 col-md-6">
            <div class="metric-card metric-card-info">
                <div class="metric-header">
                    <div class="metric-info">
                        <div class="metric-label">Total Customers</div>
                        <div class="metric-value">{{ number_format($stats['total_customers'] ?? 6482) }}</div>
                        <div class="metric-change positive">
                            <i class="bi bi-arrow-up"></i> +5.7%
                        </div>
                    </div>
                    <div class="metric-icon">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
                <div class="metric-chart">
                    <canvas id="customersChart" width="280" height="60"></canvas>
                </div>
            </div>
        </div>

        <!-- Products Card -->
        <div class="col-xl-3 col-md-6">
            <div class="metric-card metric-card-warning">
                <div class="metric-header">
                    <div class="metric-info">
                        <div class="metric-label">Total Products</div>
                        <div class="metric-value">{{ number_format($stats['total_products']) }}</div>
                        <div class="metric-change neutral">
                            <i class="bi bi-dash"></i> 0%
                        </div>
                    </div>
                    <div class="metric-icon">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
                <div class="metric-chart">
                    <canvas id="productsChart" width="280" height="60"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Dashboard Content -->
<div class="dashboard-content">
    <div class="row g-4 mb-5">
        <!-- Sales Chart -->
        <div class="col-xl-8 col-lg-7">
            <div class="dashboard-card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title">Sales Overview</h5>
                        <div class="card-actions">
                            <span class="badge bg-light text-dark">Last 7 Days</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-xl-4 col-lg-5">
            <div class="dashboard-card">
                <div class="card-header">
                    <h5 class="card-title">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <a href="{{ route('pos.index') }}" class="quick-action-btn primary">
                            <div class="action-icon">
                                <i class="bi bi-calculator"></i>
                            </div>
                            <span class="action-text">New Sale</span>
                        </a>
                        <a href="{{ route('products.create') }}" class="quick-action-btn success">
                            <div class="action-icon">
                                <i class="bi bi-plus-circle"></i>
                            </div>
                            <span class="action-text">Add Product</span>
                        </a>
                        <a href="{{ route('customers.create') }}" class="quick-action-btn info">
                            <div class="action-icon">
                                <i class="bi bi-person-plus"></i>
                            </div>
                            <span class="action-text">Add Customer</span>
                        </a>
                        @if(auth()->user()->isAdmin() || auth()->user()->isManager())
                        <a href="{{ route('report.sales') }}" class="quick-action-btn warning">
                            <div class="action-icon">
                                <i class="bi bi-graph-up"></i>
                            </div>
                            <span class="action-text">View Reports</span>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Data Tables Section -->
<div class="data-section">
    <div class="row g-4">
        <!-- Recent Sales -->
        <div class="col-xl-8 col-lg-7">
            <div class="dashboard-card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title">Recent Sales</h5>
                        <a href="{{ route('sales.index') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-arrow-right me-1"></i>View All
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="sales-table">
                            <thead>
                                <tr>
                                    <th>Sale #</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Date</th>
                                    <th>Cashier</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_sales as $sale)
                                <tr>
                                    <td>
                                        <span class="sale-badge">{{ $sale->sale_number }}</span>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <div class="customer-avatar">
                                                {{ $sale->customer ? strtoupper(substr($sale->customer->name, 0, 2)) : 'WI' }}
                                            </div>
                                            <span class="customer-name">{{ $sale->customer ? $sale->customer->name : 'Walk-in Customer' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="sale-amount">${{ number_format($sale->total_amount, 2) }}</span>
                                    </td>
                                    <td>
                                        <span class="sale-date">{{ $sale->created_at->format('M j, Y g:i A') }}</span>
                                    </td>
                                    <td>
                                        <span class="cashier-name">{{ $sale->user->name }}</span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="empty-state">
                                        <div class="empty-content">
                                            <i class="bi bi-receipt"></i>
                                            <p>No sales found</p>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="col-xl-4 col-lg-5">
            <div class="dashboard-card">
                <div class="card-header">
                    <h5 class="card-title">Top Selling Products</h5>
                </div>
                <div class="card-body">
                    <div class="products-list">
                        @forelse($top_products as $product)
                        <div class="product-item">
                            <div class="product-icon">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <div class="product-info">
                                <div class="product-name">{{ $product->name }}</div>
                                <div class="product-category">{{ $product->category->name ?? 'No Category' }}</div>
                            </div>
                            <div class="product-stats">
                                <div class="product-sold">{{ $product->total_sold ?? 0 }}</div>
                                <div class="product-label">sold</div>
                            </div>
                        </div>
                        @empty
                        <div class="empty-state">
                            <div class="empty-content">
                                <i class="bi bi-graph-up"></i>
                                <p>No sales data available</p>
                            </div>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Sales Feed -->
    <div class="row g-4 mt-4">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title">
                        <i class="bi bi-broadcast me-2"></i>Live Sales Feed
                        <span class="badge bg-primary ms-2" id="liveSalesCount">0</span>
                    </h5>
                    <div class="d-flex gap-2">
                        <small class="text-muted" id="lastUpdate">Last updated: Never</small>
                        <button class="btn btn-outline-secondary btn-sm" onclick="refreshLiveSales()">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="liveSalesFeed" class="live-sales-feed">
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-broadcast fs-1"></i>
                            <p class="mt-2">Waiting for live sales data...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Real-time Notifications -->
    <div id="realtimeNotifications" class="position-fixed top-0 end-0 p-3" style="z-index: 1050;">
        <!-- Notifications will be inserted here -->
    </div>
</div>
@endsection

@push('scripts')
<script>
// Real-time Dashboard Functionality
let realTimeEnabled = true;
let realTimeInterval;
let liveSalesInterval;
let lastSaleTimestamp = null;

// Initialize real-time dashboard
document.addEventListener('DOMContentLoaded', function() {
    initializeRealTime();
    startRealTimeUpdates();
});

function initializeRealTime() {
    // Start real-time updates
    startRealTimeUpdates();
    
    // Update status
    updateRealTimeStatus();
}

function startRealTimeUpdates() {
    if (!realTimeEnabled) return;
    
    // Update dashboard data every 30 seconds
    realTimeInterval = setInterval(updateDashboardData, 30000);
    
    // Update live sales every 10 seconds
    liveSalesInterval = setInterval(updateLiveSales, 10000);
    
    // Initial load
    updateDashboardData();
    updateLiveSales();
}

function stopRealTimeUpdates() {
    if (realTimeInterval) {
        clearInterval(realTimeInterval);
        realTimeInterval = null;
    }
    if (liveSalesInterval) {
        clearInterval(liveSalesInterval);
        liveSalesInterval = null;
    }
}

function toggleRealTime() {
    realTimeEnabled = !realTimeEnabled;
    
    if (realTimeEnabled) {
        startRealTimeUpdates();
        showNotification('Real-time updates enabled', 'success');
    } else {
        stopRealTimeUpdates();
        showNotification('Real-time updates paused', 'warning');
    }
    
    updateRealTimeStatus();
}

function updateRealTimeStatus() {
    const statusBadge = document.getElementById('realTimeStatus');
    const toggleButton = document.getElementById('realTimeToggle');
    
    if (realTimeEnabled) {
        statusBadge.className = 'badge bg-success';
        statusBadge.innerHTML = '<i class="bi bi-circle-fill me-1" style="font-size: 0.6em;"></i>Live';
        toggleButton.innerHTML = '<i class="bi bi-pause-fill"></i> Pause Updates';
        toggleButton.className = 'btn btn-outline-warning btn-sm';
    } else {
        statusBadge.className = 'badge bg-secondary';
        statusBadge.innerHTML = '<i class="bi bi-pause-fill me-1" style="font-size: 0.6em;"></i>Paused';
        toggleButton.innerHTML = '<i class="bi bi-play-fill"></i> Resume Updates';
        toggleButton.className = 'btn btn-outline-success btn-sm';
    }
}

function updateDashboardData() {
    if (!realTimeEnabled) return;
    
    fetch('{{ route("api.dashboard.realtime") }}')
        .then(response => response.json())
        .then(data => {
            updateMetricCards(data.stats);
            updateSalesChart(data.sales_chart);
            showNotifications(data.notifications);
            
            // Update last update time
            document.getElementById('lastUpdate').textContent = 
                'Last updated: ' + new Date().toLocaleTimeString();
        })
        .catch(error => {
            console.error('Error updating dashboard:', error);
            showNotification('Failed to update dashboard data', 'danger');
        });
}

function updateLiveSales() {
    if (!realTimeEnabled) return;
    
    fetch('{{ route("api.dashboard.live-sales") }}')
        .then(response => response.json())
        .then(data => {
            updateLiveSalesFeed(data.sales);
            document.getElementById('liveSalesCount').textContent = data.count;
            
            // Check for new sales
            if (data.sales.length > 0) {
                const latestSale = data.sales[0];
                if (lastSaleTimestamp && new Date(latestSale.timestamp) > new Date(lastSaleTimestamp)) {
                    showNewSaleNotification(latestSale);
                }
                lastSaleTimestamp = latestSale.timestamp;
            }
        })
        .catch(error => {
            console.error('Error updating live sales:', error);
        });
}

function updateMetricCards(stats) {
    // Update revenue card
    const revenueValue = document.querySelector('.metric-card-primary .metric-value');
    if (revenueValue) {
        revenueValue.textContent = '$' + Number(stats.total_sales).toLocaleString('en-US', {minimumFractionDigits: 2});
    }
    
    // Update orders card
    const ordersValue = document.querySelector('.metric-card-success .metric-value');
    if (ordersValue) {
        ordersValue.textContent = Number(stats.total_orders).toLocaleString();
    }
    
    // Update customers card
    const customersValue = document.querySelector('.metric-card-info .metric-value');
    if (customersValue) {
        customersValue.textContent = Number(stats.total_customers).toLocaleString();
    }
    
    // Update products card
    const productsValue = document.querySelector('.metric-card-warning .metric-value');
    if (productsValue) {
        productsValue.textContent = Number(stats.total_products).toLocaleString();
    }
    
    // Update percentage changes
    updateMetricChanges(stats);
}

function updateMetricChanges(stats) {
    const salesChange = document.querySelector('.metric-card-primary .metric-change');
    const ordersChange = document.querySelector('.metric-card-success .metric-change');
    
    if (salesChange) {
        const change = stats.sales_change;
        salesChange.className = `metric-change ${change >= 0 ? 'positive' : 'negative'}`;
        salesChange.innerHTML = `<i class="bi bi-arrow-${change >= 0 ? 'up' : 'down'}"></i> ${Math.abs(change)}%`;
    }
    
    if (ordersChange) {
        const change = stats.orders_change;
        ordersChange.className = `metric-change ${change >= 0 ? 'positive' : 'negative'}`;
        ordersChange.innerHTML = `<i class="bi bi-arrow-${change >= 0 ? 'up' : 'down'}"></i> ${Math.abs(change)}%`;
    }
}

function updateSalesChart(chartData) {
    if (typeof salesChart !== 'undefined' && salesChart) {
        salesChart.data.labels = chartData.labels;
        salesChart.data.datasets[0].data = chartData.sales;
        salesChart.update('none'); // No animation for real-time updates
    }
}

function updateLiveSalesFeed(sales) {
    const feedContainer = document.getElementById('liveSalesFeed');
    
    if (sales.length === 0) {
        feedContainer.innerHTML = `
            <div class="text-center text-muted py-4">
                <i class="bi bi-broadcast fs-1"></i>
                <p class="mt-2">No recent sales in the last 5 minutes</p>
            </div>
        `;
        return;
    }
    
    const salesHtml = sales.map(sale => `
        <div class="live-sale-item" data-sale-id="${sale.id}">
            <div class="sale-indicator">
                <i class="bi bi-circle-fill text-success"></i>
            </div>
            <div class="sale-details">
                <div class="sale-header">
                    <span class="sale-customer">${sale.customer_name}</span>
                    <span class="sale-amount">$${Number(sale.total_amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</span>
                </div>
                <div class="sale-meta">
                    <span class="sale-items">${sale.items_count} items</span>
                    <span class="sale-cashier">by ${sale.cashier}</span>
                    <span class="sale-time">${sale.created_at}</span>
                </div>
            </div>
        </div>
    `).join('');
    
    feedContainer.innerHTML = salesHtml;
}

function refreshLiveSales() {
    updateLiveSales();
    showNotification('Live sales refreshed', 'info');
}

function showNewSaleNotification(sale) {
    const notification = {
        type: 'success',
        title: 'New Sale!',
        message: `${sale.customer_name} - $${Number(sale.total_amount).toLocaleString('en-US', {minimumFractionDigits: 2})}`,
        autoHide: true
    };
    
    showNotification(notification.message, notification.type, notification.title);
}

function showNotifications(notifications) {
    // This would show system notifications from the API
    notifications.forEach(notification => {
        if (Math.random() > 0.8) { // Only show occasionally to avoid spam
            showNotification(notification.message, notification.type, notification.title);
        }
    });
}

function showNotification(message, type = 'info', title = null) {
    const notificationContainer = document.getElementById('realtimeNotifications');
    const notificationId = 'notification-' + Date.now();
    
    const notificationHtml = `
        <div class="toast align-items-center text-white bg-${type} border-0" role="alert" id="${notificationId}">
            <div class="d-flex">
                <div class="toast-body">
                    ${title ? `<strong>${title}</strong><br>` : ''}
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;
    
    notificationContainer.insertAdjacentHTML('beforeend', notificationHtml);
    
    const toastElement = document.getElementById(notificationId);
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: 5000
    });
    
    toast.show();
    
    // Remove element after it's hidden
    toastElement.addEventListener('hidden.bs.toast', function() {
        toastElement.remove();
    });
}

// Modern Metric Chart Functions
function createMetricChart(canvasId, type, color) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const width = canvas.width;
    const height = canvas.height;
    
    // Clear canvas
    ctx.clearRect(0, 0, width, height);
    
    if (type === 'line') {
        createLineChart(ctx, width, height, color);
    } else if (type === 'bar') {
        createBarChart(ctx, width, height, color);
    }
}

function createLineChart(ctx, width, height, color) {
    // Create gradient
    const gradient = ctx.createLinearGradient(0, 0, 0, height);
    gradient.addColorStop(0, color + '40');
    gradient.addColorStop(1, color + '10');
    
    // Generate smooth curve data
    const points = [];
    for (let i = 0; i <= 20; i++) {
        const x = (i / 20) * width;
        const y = height * (0.3 + 0.4 * Math.sin(i * 0.3) + 0.2 * Math.random());
        points.push({x, y});
    }
    
    // Draw filled area
    ctx.beginPath();
    ctx.moveTo(0, height);
    points.forEach((point, index) => {
        if (index === 0) {
            ctx.lineTo(point.x, point.y);
        } else {
            const prevPoint = points[index - 1];
            const cpx = (prevPoint.x + point.x) / 2;
            ctx.quadraticCurveTo(prevPoint.x, prevPoint.y, cpx, (prevPoint.y + point.y) / 2);
        }
    });
    ctx.lineTo(width, height);
    ctx.closePath();
    ctx.fillStyle = gradient;
    ctx.fill();
    
    // Draw line
    ctx.beginPath();
    points.forEach((point, index) => {
        if (index === 0) {
            ctx.moveTo(point.x, point.y);
        } else {
            const prevPoint = points[index - 1];
            const cpx = (prevPoint.x + point.x) / 2;
            ctx.quadraticCurveTo(prevPoint.x, prevPoint.y, cpx, (prevPoint.y + point.y) / 2);
        }
    });
    ctx.strokeStyle = color;
    ctx.lineWidth = 2;
    ctx.stroke();
}

function createBarChart(ctx, width, height, color) {
    const barCount = 12;
    const barWidth = (width / barCount) * 0.6;
    const spacing = width / barCount;
    
    // Generate random heights
    const barHeights = Array.from({length: barCount}, () => 0.2 + Math.random() * 0.6);
    
    for (let i = 0; i < barCount; i++) {
        const x = i * spacing + (spacing - barWidth) / 2;
        const barHeight = barHeights[i] * height * 0.8;
        const y = height - barHeight;
        
        ctx.fillStyle = color;
        ctx.fillRect(x, y, barWidth, barHeight);
    }
}

// Initialize metric charts with exact Velok colors
document.addEventListener('DOMContentLoaded', function() {
    // Gray mountain charts for Total Revenue and Cancelled Orders (like in reference)
    createMetricChart('revenueChart', 'line', '#8B9CB5');
    createMetricChart('customersChart', 'line', '#8B9CB5');
    
    // Green bar charts for Total Orders and Total Customers (like in reference)
    createMetricChart('ordersChart', 'bar', '#00D084');
    createMetricChart('productsChart', 'bar', '#00D084');
});

// Sales Chart
const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: [
            @foreach($sales_chart as $data)
                '{{ \Carbon\Carbon::parse($data->date)->format("M j") }}',
            @endforeach
        ],
        datasets: [{
            label: 'Sales ($)',
            data: [
                @foreach($sales_chart as $data)
                    {{ $data->total }},
                @endforeach
            ],
            borderColor: '#00D084',
            backgroundColor: 'rgba(0, 208, 132, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#00D084',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            intersect: false,
            mode: 'index'
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: '#ffffff',
                bodyColor: '#ffffff',
                borderColor: '#00D084',
                borderWidth: 1,
                cornerRadius: 8,
                displayColors: false,
                callbacks: {
                    label: function(context) {
                        return 'Sales: $' + context.parsed.y.toLocaleString();
                    }
                }
            }
        },
        scales: {
            x: {
                grid: {
                    display: false
                },
                border: {
                    display: false
                },
                ticks: {
                    color: 'var(--text-muted)'
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: 'var(--border-color)',
                    drawBorder: false
                },
                border: {
                    display: false
                },
                ticks: {
                    color: 'var(--text-muted)',
                    callback: function(value, index, values) {
                        return '$' + value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Update chart colors based on theme
function updateChartTheme() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const gridColor = isDark ? '#334155' : '#e2e8f0';
    const textColor = isDark ? '#64748b' : '#94a3b8';
    
    salesChart.options.scales.y.grid.color = gridColor;
    salesChart.options.scales.y.ticks.color = textColor;
    salesChart.options.scales.x.ticks.color = textColor;
    salesChart.update();
}

// Listen for theme changes
const observer = new MutationObserver(function(mutations) {
    mutations.forEach(function(mutation) {
        if (mutation.type === 'attributes' && mutation.attributeName === 'data-theme') {
            updateChartTheme();
        }
    });
});

observer.observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['data-theme']
});
</script>
@endpush