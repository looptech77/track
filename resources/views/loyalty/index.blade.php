@extends('layouts.admin')

@section('title', 'Loyalty Program')
@section('breadcrumb', 'Loyalty Program')

@push('styles')
<style>
.loyalty-tier-card {
    border: 2px solid;
    border-radius: 12px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.loyalty-tier-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--tier-color), rgba(255,255,255,0.3));
}

.loyalty-tier-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.tier-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: white;
    margin-bottom: 15px;
}

.loyalty-stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 15px;
}

.loyalty-stats-card .card-body {
    padding: 2rem;
}

.stats-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 15px;
}

.tier-distribution-chart {
    height: 300px;
}

.recent-transaction {
    padding: 15px;
    border-left: 4px solid #007bff;
    margin-bottom: 10px;
    background: #f8f9fa;
    border-radius: 0 8px 8px 0;
}

.transaction-type-earned {
    border-left-color: #28a745;
}

.transaction-type-redeemed {
    border-left-color: #dc3545;
}

.transaction-type-bonus {
    border-left-color: #ffc107;
}
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Loyalty Program Management</h1>
            <p class="text-muted">Manage customer loyalty tiers, points, and rewards</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('loyalty.tiers') }}" class="btn btn-outline-primary">
                <i class="bi bi-gear"></i> Manage Tiers
            </a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPointsModal">
                <i class="bi bi-plus-circle"></i> Add Points
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card loyalty-stats-card">
                <div class="card-body text-center">
                    <div class="stats-icon mx-auto">
                        <i class="bi bi-people"></i>
                    </div>
                    <h3 class="mb-1">{{ number_format($stats['total_members']) }}</h3>
                    <p class="mb-0 opacity-75">Total Members</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card loyalty-stats-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                <div class="card-body text-center">
                    <div class="stats-icon mx-auto">
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <h3 class="mb-1">{{ number_format($stats['total_points_issued']) }}</h3>
                    <p class="mb-0 opacity-75">Points Issued</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card loyalty-stats-card" style="background: linear-gradient(135deg, #fc4a1a 0%, #f7b733 100%);">
                <div class="card-body text-center">
                    <div class="stats-icon mx-auto">
                        <i class="bi bi-gift"></i>
                    </div>
                    <h3 class="mb-1">{{ number_format($stats['total_points_redeemed']) }}</h3>
                    <p class="mb-0 opacity-75">Points Redeemed</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card loyalty-stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body text-center">
                    <div class="stats-icon mx-auto">
                        <i class="bi bi-award"></i>
                    </div>
                    <h3 class="mb-1">{{ number_format($stats['active_rewards']) }}</h3>
                    <p class="mb-0 opacity-75">Active Rewards</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Loyalty Tiers -->
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-trophy me-2"></i>Loyalty Tiers
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach($tiers as $tier)
                        <div class="col-md-6 col-lg-3">
                            <div class="loyalty-tier-card card h-100" style="--tier-color: {{ $tier->color }}; border-color: {{ $tier->color }};">
                                <div class="card-body text-center">
                                    <div class="tier-icon mx-auto" style="background: {{ $tier->color }};">
                                        <i class="{{ $tier->icon }}"></i>
                                    </div>
                                    <h5 class="card-title" style="color: {{ $tier->color }};">{{ $tier->name }}</h5>
                                    <p class="card-text small text-muted">{{ $tier->description }}</p>
                                    
                                    <div class="tier-stats mt-3">
                                        <div class="row text-center">
                                            <div class="col-6">
                                                <div class="fw-bold">{{ $tier->customerLoyaltyAccounts->count() }}</div>
                                                <small class="text-muted">Members</small>
                                            </div>
                                            <div class="col-6">
                                                <div class="fw-bold">{{ $tier->points_multiplier }}x</div>
                                                <small class="text-muted">Multiplier</small>
                                            </div>
                                        </div>
                                    </div>

                                    @if($tier->discount_percentage > 0)
                                    <div class="mt-2">
                                        <span class="badge bg-success">{{ $tier->discount_percentage }}% Discount</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Tier Distribution Chart -->
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-pie-chart me-2"></i>Member Distribution
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="tierDistributionChart" class="tier-distribution-chart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="row g-4 mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-clock-history me-2"></i>Recent Points Transactions
                    </h5>
                </div>
                <div class="card-body">
                    @forelse($recentTransactions as $transaction)
                    <div class="recent-transaction transaction-type-{{ $transaction->type }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold">{{ $transaction->customerLoyaltyAccount->customer->name }}</div>
                                <div class="text-muted small">{{ $transaction->description }}</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold {{ $transaction->type === 'earned' ? 'text-success' : 'text-danger' }}">
                                    {{ $transaction->type === 'earned' ? '+' : '' }}{{ number_format($transaction->points) }} pts
                                </div>
                                <div class="text-muted small">{{ $transaction->created_at->format('M j, Y g:i A') }}</div>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-1"></i>
                        <p class="mt-2">No recent transactions</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Points Modal -->
<div class="modal fade" id="addPointsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Points to Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addPointsForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Search Customer</label>
                        <input type="text" class="form-control" id="customerSearch" placeholder="Enter loyalty card number or customer name">
                        <div id="customerSearchResults" class="mt-2"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Points to Add</label>
                        <input type="number" class="form-control" id="pointsToAdd" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" class="form-control" id="pointsDescription" placeholder="Reason for adding points" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Points</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Tier Distribution Chart
const tierData = @json($tierDistribution);
const tierColors = @json($tiers->pluck('color'));

const ctx = document.getElementById('tierDistributionChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: tierData.map(item => item.loyalty_tier.name),
        datasets: [{
            data: tierData.map(item => item.count),
            backgroundColor: tierData.map(item => item.loyalty_tier.color),
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    usePointStyle: true
                }
            }
        }
    }
});

// Customer search functionality
let selectedCustomerAccountId = null;

document.getElementById('customerSearch').addEventListener('input', function(e) {
    const query = e.target.value;
    if (query.length < 2) {
        document.getElementById('customerSearchResults').innerHTML = '';
        return;
    }

    // Search by loyalty card number
    if (query.startsWith('LC')) {
        fetch(`{{ route('loyalty.search-by-card') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ card_number: query })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showCustomerResult(data.customer);
            } else {
                document.getElementById('customerSearchResults').innerHTML = 
                    '<div class="alert alert-warning">Customer not found</div>';
            }
        });
    }
});

function showCustomerResult(customer) {
    selectedCustomerAccountId = customer.id;
    document.getElementById('customerSearchResults').innerHTML = `
        <div class="card">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">${customer.name}</div>
                        <div class="text-muted small">${customer.loyalty_card_number}</div>
                    </div>
                    <div class="text-end">
                        <div class="badge" style="background-color: ${customer.tier.color};">
                            <i class="${customer.tier.icon}"></i> ${customer.tier.name}
                        </div>
                        <div class="small text-muted">${customer.points_balance} points</div>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Add points form submission
document.getElementById('addPointsForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (!selectedCustomerAccountId) {
        alert('Please select a customer first');
        return;
    }

    const formData = {
        customer_loyalty_account_id: selectedCustomerAccountId,
        points: document.getElementById('pointsToAdd').value,
        description: document.getElementById('pointsDescription').value
    };

    fetch(`{{ route('loyalty.add-points') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Points added successfully!');
            location.reload();
        } else {
            alert('Error adding points: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while adding points');
    });
});
</script>
@endpush