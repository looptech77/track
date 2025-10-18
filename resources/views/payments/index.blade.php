@extends('layouts.admin')

@section('title', 'Payment Management')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Payment Management</h1>
                <div>
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#paymentMethodsModal">
                        <i class="bi bi-gear"></i> Manage Methods
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Today's Transactions</h6>
                            <h3 class="mb-0">{{ $stats['total_transactions_today'] }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-credit-card fs-1"></i>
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
                            <h6 class="card-title">Today's Revenue</h6>
                            <h3 class="mb-0">${{ number_format($stats['total_amount_today'], 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-cash-stack fs-1"></i>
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
                            <h6 class="card-title">Pending Payments</h6>
                            <h3 class="mb-0">{{ $stats['pending_transactions'] }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-clock fs-1"></i>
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
                            <h6 class="card-title">Failed Today</h6>
                            <h3 class="mb-0">{{ $stats['failed_transactions_today'] }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-x-circle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Methods -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Active Payment Methods</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($paymentMethods as $method)
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="card h-100" style="border-color: {{ $method->color }};">
                                <div class="card-body text-center">
                                    <i class="{{ $method->icon }}" style="font-size: 2rem; color: {{ $method->color }};"></i>
                                    <h6 class="mt-2 mb-1">{{ $method->name }}</h6>
                                    <small class="text-muted">{{ ucwords(str_replace('_', ' ', $method->type)) }}</small>
                                    @if($method->processing_fee_percentage > 0 || $method->processing_fee_fixed > 0)
                                        <div class="mt-2">
                                            <span class="badge bg-warning">
                                                @if($method->processing_fee_percentage > 0)
                                                    {{ $method->processing_fee_percentage }}%
                                                @endif
                                                @if($method->processing_fee_fixed > 0)
                                                    +${{ $method->processing_fee_fixed }}
                                                @endif
                                                fee
                                            </span>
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
    </div>

    <!-- Recent Transactions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Transactions</h5>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshTransactions()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#filterModal">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>Sale</th>
                                    <th>Payment Method</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Reference</th>
                                    <th>Processed By</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentTransactions as $transaction)
                                <tr>
                                    <td>
                                        <code>#{{ $transaction->id }}</code>
                                    </td>
                                    <td>
                                        <a href="{{ route('sales.show', $transaction->sale_id) }}" class="text-decoration-none">
                                            {{ $transaction->sale->sale_number ?? 'N/A' }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="{{ $transaction->paymentMethod->icon }}" style="color: {{ $transaction->paymentMethod->color }};" class="me-2"></i>
                                            <span>{{ $transaction->paymentMethod->name }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>${{ number_format($transaction->amount, 2) }}</strong>
                                        @if($transaction->processing_fee > 0)
                                            <br><small class="text-muted">+${{ number_format($transaction->processing_fee, 2) }} fee</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $transaction->getStatusBadgeClass() }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($transaction->reference_number)
                                            <code>{{ $transaction->reference_number }}</code>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $transaction->processedBy->name ?? 'System' }}
                                    </td>
                                    <td>
                                        <span title="{{ $transaction->created_at->format('Y-m-d H:i:s') }}">
                                            {{ $transaction->created_at->diffForHumans() }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" onclick="viewTransaction({{ $transaction->id }})">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            @if($transaction->isCompleted())
                                                <button type="button" class="btn btn-outline-warning" onclick="refundTransaction({{ $transaction->id }})">
                                                    <i class="bi bi-arrow-counterclockwise"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        <i class="bi bi-credit-card fs-1 d-block mb-2"></i>
                                        No transactions found
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Transaction Details Modal -->
<div class="modal fade" id="transactionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transaction Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="transactionDetails">
                <!-- Transaction details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Refund Modal -->
<div class="modal fade" id="refundModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Refund Transaction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="refundForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="refundAmount" class="form-label">Refund Amount</label>
                        <input type="number" class="form-control" id="refundAmount" step="0.01" min="0.01">
                        <div class="form-text">Leave empty to refund full amount</div>
                    </div>
                    <div class="mb-3">
                        <label for="refundReason" class="form-label">Reason for Refund</label>
                        <textarea class="form-control" id="refundReason" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Process Refund</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentTransactionId = null;

function refreshTransactions() {
    location.reload();
}

function viewTransaction(transactionId) {
    // Load transaction details via AJAX
    $.get(`/api/payments/transaction/${transactionId}`, function(response) {
        if (response.success) {
            displayTransactionDetails(response.transaction);
            $('#transactionModal').modal('show');
        }
    }).fail(function() {
        alert('Failed to load transaction details');
    });
}

function displayTransactionDetails(transaction) {
    const details = `
        <div class="row">
            <div class="col-md-6">
                <h6>Transaction Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>ID:</strong></td><td>#${transaction.id}</td></tr>
                    <tr><td><strong>Amount:</strong></td><td>$${parseFloat(transaction.amount).toFixed(2)}</td></tr>
                    <tr><td><strong>Processing Fee:</strong></td><td>$${parseFloat(transaction.processing_fee).toFixed(2)}</td></tr>
                    <tr><td><strong>Status:</strong></td><td><span class="badge ${getStatusBadgeClass(transaction.status)}">${transaction.status.toUpperCase()}</span></td></tr>
                    <tr><td><strong>Reference:</strong></td><td>${transaction.reference_number || 'N/A'}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6>Payment Method</h6>
                <div class="d-flex align-items-center mb-3">
                    <i class="${transaction.payment_method.icon}" style="color: ${transaction.payment_method.color}; font-size: 2rem;" class="me-3"></i>
                    <div>
                        <h6 class="mb-0">${transaction.payment_method.name}</h6>
                        <small class="text-muted">${transaction.payment_method.type.replace('_', ' ').toUpperCase()}</small>
                    </div>
                </div>
            </div>
        </div>
        ${transaction.gateway_response ? `
        <div class="mt-3">
            <h6>Gateway Response</h6>
            <pre class="bg-light p-3 rounded"><code>${JSON.stringify(transaction.gateway_response, null, 2)}</code></pre>
        </div>
        ` : ''}
        ${transaction.notes ? `
        <div class="mt-3">
            <h6>Notes</h6>
            <p>${transaction.notes}</p>
        </div>
        ` : ''}
    `;
    
    $('#transactionDetails').html(details);
}

function refundTransaction(transactionId) {
    currentTransactionId = transactionId;
    $('#refundForm')[0].reset();
    $('#refundModal').modal('show');
}

function getStatusBadgeClass(status) {
    const classes = {
        'completed': 'bg-success',
        'pending': 'bg-warning',
        'failed': 'bg-danger',
        'refunded': 'bg-info',
        'cancelled': 'bg-secondary'
    };
    return classes[status] || 'bg-secondary';
}

$('#refundForm').on('submit', function(e) {
    e.preventDefault();
    
    const formData = {
        amount: $('#refundAmount').val() || null,
        reason: $('#refundReason').val()
    };
    
    $.post(`/payments/refund/${currentTransactionId}`, formData, function(response) {
        if (response.success) {
            alert('Refund processed successfully');
            $('#refundModal').modal('hide');
            location.reload();
        } else {
            alert('Refund failed: ' + response.message);
        }
    }).fail(function() {
        alert('Refund processing failed');
    });
});
</script>
@endpush