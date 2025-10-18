@extends('layouts.admin')

@section('title', 'Inventory Automation')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">
                    <i class="bi bi-robot me-2"></i>
                    Inventory Automation
                </h1>
                <div class="btn-group">
                    <button type="button" class="btn btn-primary" onclick="generateAutomatedOrders()">
                        <i class="bi bi-gear-fill me-1"></i>
                        Generate Orders
                    </button>
                    <button type="button" class="btn btn-outline-primary" onclick="optimizeReorderPoints()">
                        <i class="bi bi-graph-up-arrow me-1"></i>
                        Optimize Points
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="refreshAnalytics()">
                        <i class="bi bi-arrow-clockwise me-1"></i>
                        Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Automation Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Products Tracked</h6>
                            <h3 class="mb-0">{{ $automationStats['total_products'] }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-box-seam fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Auto-Reorder Enabled</h6>
                            <h3 class="mb-0">{{ $automationStats['auto_reorder_enabled'] }}</h3>
                            <small>{{ $automationStats['automation_coverage'] }}% coverage</small>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-arrow-repeat fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Needs Reorder</h6>
                            <h3 class="mb-0">{{ $automationStats['needs_reorder'] }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-exclamation-triangle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Critical Stock</h6>
                            <h3 class="mb-0">{{ $automationStats['critical_stock'] }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-exclamation-octagon fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Performance -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-calendar-month me-2"></i>
                        This Month's Performance
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <div class="text-center">
                                <h4 class="text-primary">{{ $automationStats['automated_orders_this_month'] }}</h4>
                                <small class="text-muted">Automated Orders</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-center">
                                <h4 class="text-success">${{ number_format($automationStats['automated_orders_value'], 2) }}</h4>
                                <small class="text-muted">Total Value</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-graph-up me-2"></i>
                        Stock Level Distribution
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="stockLevelChart" height="150"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Reorder Recommendations -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-list-check me-2"></i>
                        Reorder Recommendations
                    </h5>
                    <span class="badge bg-warning">{{ $reorderRecommendations->count() }} items</span>
                </div>
                <div class="card-body">
                    @if($reorderRecommendations->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Current Stock</th>
                                        <th>Reorder Point</th>
                                        <th>Recommended Qty</th>
                                        <th>Supplier</th>
                                        <th>Est. Cost</th>
                                        <th>Urgency</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($reorderRecommendations as $item)
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong>{{ $item['name'] }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ $item['sku'] }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $item['current_stock'] <= $item['reorder_point'] * 0.25 ? 'danger' : 'warning' }}">
                                                    {{ $item['current_stock'] }}
                                                </span>
                                            </td>
                                            <td>{{ $item['reorder_point'] }}</td>
                                            <td>
                                                <strong>{{ $item['recommended_quantity'] }}</strong>
                                            </td>
                                            <td>
                                                @if($item['primary_supplier'])
                                                    {{ $item['primary_supplier']['name'] }}
                                                @else
                                                    <span class="text-muted">No supplier</span>
                                                @endif
                                            </td>
                                            <td>${{ number_format($item['estimated_cost'], 2) }}</td>
                                            <td>
                                                <span class="badge bg-{{ 
                                                    $item['urgency'] === 'critical' ? 'danger' : 
                                                    ($item['urgency'] === 'high' ? 'warning' : 
                                                    ($item['urgency'] === 'medium' ? 'info' : 'secondary')) 
                                                }}">
                                                    {{ ucfirst($item['urgency']) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary" 
                                                            onclick="viewDemandForecast({{ $item['id'] }})">
                                                        <i class="bi bi-graph-up"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary" 
                                                            onclick="editReorderSettings({{ $item['id'] }})">
                                                        <i class="bi bi-gear"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="bi bi-check-circle text-success fs-1"></i>
                            <h5 class="mt-3">All products are well-stocked!</h5>
                            <p class="text-muted">No reorder recommendations at this time.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Automated Orders -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-clock-history me-2"></i>
                        Recent Automated Orders
                    </h5>
                </div>
                <div class="card-body">
                    @if($recentAutomatedOrders->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>PO Number</th>
                                        <th>Supplier</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentAutomatedOrders as $order)
                                        <tr>
                                            <td>
                                                <a href="{{ route('purchase-orders.show', $order->id) }}" class="text-decoration-none">
                                                    {{ $order->po_number }}
                                                </a>
                                            </td>
                                            <td>{{ $order->supplier->name }}</td>
                                            <td>{{ $order->purchaseOrderItems->count() }} items</td>
                                            <td>${{ number_format($order->total_amount, 2) }}</td>
                                            <td>
                                                <span class="badge bg-{{ 
                                                    $order->status === 'received' ? 'success' : 
                                                    ($order->status === 'pending' ? 'warning' : 'secondary') 
                                                }}">
                                                    {{ ucfirst($order->status) }}
                                                </span>
                                            </td>
                                            <td>{{ $order->created_at->format('M j, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="bi bi-inbox text-muted fs-1"></i>
                            <h5 class="mt-3">No automated orders yet</h5>
                            <p class="text-muted">Automated orders will appear here once generated.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Demand Forecast Modal -->
<div class="modal fade" id="demandForecastModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-graph-up me-2"></i>
                    Demand Forecast
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="demandForecastContent">
                    <div class="text-center py-4">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reorder Settings Modal -->
<div class="modal fade" id="reorderSettingsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-gear me-2"></i>
                    Reorder Settings
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="reorderSettingsForm">
                <div class="modal-body">
                    <input type="hidden" id="productId" name="product_id">
                    
                    <div class="mb-3">
                        <label for="reorderPoint" class="form-label">Reorder Point</label>
                        <input type="number" class="form-control" id="reorderPoint" name="reorder_point" min="0" required>
                        <div class="form-text">Stock level that triggers reorder</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reorderQuantity" class="form-label">Reorder Quantity</label>
                        <input type="number" class="form-control" id="reorderQuantity" name="reorder_quantity" min="1" required>
                        <div class="form-text">Quantity to order when reorder point is reached</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="leadTimeDays" class="form-label">Lead Time (Days)</label>
                        <input type="number" class="form-control" id="leadTimeDays" name="lead_time_days" min="0" step="0.1" required>
                        <div class="form-text">Expected delivery time from supplier</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="safetyStock" class="form-label">Safety Stock</label>
                        <input type="number" class="form-control" id="safetyStock" name="safety_stock" min="0" step="0.1" required>
                        <div class="form-text">Buffer stock to prevent stockouts</div>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="autoReorder" name="auto_reorder">
                        <label class="form-check-label" for="autoReorder">
                            Enable automatic reordering
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Initialize stock level chart
document.addEventListener('DOMContentLoaded', function() {
    initializeStockLevelChart();
});

function initializeStockLevelChart() {
    const ctx = document.getElementById('stockLevelChart').getContext('2d');
    
    // Get analytics data
    fetch('/api/inventory/analytics')
        .then(response => response.json())
        .then(data => {
            const stockLevels = data.stock_levels;
            
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Critical', 'Low', 'Adequate', 'Overstocked'],
                    datasets: [{
                        data: [
                            stockLevels.critical,
                            stockLevels.low,
                            stockLevels.adequate,
                            stockLevels.overstocked
                        ],
                        backgroundColor: [
                            '#dc3545',
                            '#ffc107',
                            '#28a745',
                            '#6c757d'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        });
}

function generateAutomatedOrders() {
    if (!confirm('Generate automated purchase orders for all products that need reordering?')) {
        return;
    }
    
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Generating...';
    btn.disabled = true;
    
    fetch('/inventory/automation/generate-orders', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            setTimeout(() => location.reload(), 2000);
        } else {
            showToast('error', data.message || 'Failed to generate orders');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'An error occurred while generating orders');
    })
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

function optimizeReorderPoints() {
    if (!confirm('Optimize reorder points for all products based on sales history?')) {
        return;
    }
    
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Optimizing...';
    btn.disabled = true;
    
    fetch('/inventory/automation/optimize-reorder-points', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            setTimeout(() => location.reload(), 2000);
        } else {
            showToast('error', data.message || 'Failed to optimize reorder points');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'An error occurred while optimizing reorder points');
    })
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

function refreshAnalytics() {
    location.reload();
}

function viewDemandForecast(productId) {
    const modal = new bootstrap.Modal(document.getElementById('demandForecastModal'));
    modal.show();
    
    fetch(`/inventory/automation/demand-forecast/${productId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayDemandForecast(data);
            } else {
                document.getElementById('demandForecastContent').innerHTML = 
                    '<div class="alert alert-danger">Failed to load demand forecast</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('demandForecastContent').innerHTML = 
                '<div class="alert alert-danger">An error occurred while loading forecast</div>';
        });
}

function displayDemandForecast(data) {
    const content = `
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body text-center">
                        <h5>Current Stock</h5>
                        <h3 class="text-primary">${data.current_stock}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body text-center">
                        <h5>Reorder Point</h5>
                        <h3 class="text-warning">${data.reorder_point}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body text-center">
                        <h5>Daily Sales Avg</h5>
                        <h3 class="text-info">${data.average_daily_sales}</h3>
                    </div>
                </div>
            </div>
        </div>
        
        <h6>Demand Forecast</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Period</th>
                        <th>Historical Sales</th>
                        <th>Daily Average</th>
                        <th>Projected Demand</th>
                    </tr>
                </thead>
                <tbody>
                    ${Object.entries(data.forecast).map(([period, forecast]) => `
                        <tr>
                            <td>${period.replace('_', ' ')}</td>
                            <td>${forecast.historical_sales}</td>
                            <td>${forecast.daily_average}</td>
                            <td>${forecast.projected_demand}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
    
    document.getElementById('demandForecastContent').innerHTML = content;
}

function editReorderSettings(productId) {
    // Load current settings
    fetch(`/products/${productId}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('productId').value = productId;
            document.getElementById('reorderPoint').value = data.reorder_point || 0;
            document.getElementById('reorderQuantity').value = data.reorder_quantity || 1;
            document.getElementById('leadTimeDays').value = data.lead_time_days || 7;
            document.getElementById('safetyStock').value = data.safety_stock || 0;
            document.getElementById('autoReorder').checked = data.auto_reorder || false;
            
            const modal = new bootstrap.Modal(document.getElementById('reorderSettingsModal'));
            modal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('error', 'Failed to load product settings');
        });
}

// Handle reorder settings form submission
document.getElementById('reorderSettingsForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    data.auto_reorder = document.getElementById('autoReorder').checked;
    
    fetch('/inventory/automation/update-reorder-settings', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            bootstrap.Modal.getInstance(document.getElementById('reorderSettingsModal')).hide();
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast('error', data.message || 'Failed to update settings');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'An error occurred while updating settings');
    });
});

function showToast(type, message) {
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    // Add to toast container
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container position-fixed top-0 end-0 p-3';
        document.body.appendChild(container);
    }
    
    container.appendChild(toast);
    
    // Show toast
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Remove from DOM after hiding
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}
</script>
@endsection