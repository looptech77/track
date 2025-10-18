@extends('layouts.admin')

@section('title', 'Index')

@section('content')
<div>
    <div class="row">
        <div class="col-12">
            <h1 class="h3 mb-4">Point of Sale</h1>
        </div>
    </div>

    <div class="row">
        <!-- Products Section -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">Products</h5>
                        </div>
                        <div class="col-auto">
                            <div class="input-group">
                                <input type="text" class="form-control" id="productSearch" placeholder="Search products... (Ctrl+F)">
                                <button class="btn btn-outline-secondary" type="button">
                                    <i class="bi bi-search"></i>
                                </button>
                                <button class="btn btn-outline-info" type="button" onclick="$('#shortcutsModal').length ? $('#shortcutsModal').modal('show') : initKeyboardShortcuts() && setTimeout(() => $('#shortcutsModal').modal('show'), 100)" title="Keyboard Shortcuts (F12)">
                                    <i class="bi bi-keyboard"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row" id="productsGrid">
                        @foreach($products as $product)
                        <div class="col-xl-3 col-lg-4 col-md-6 mb-3 product-item" data-name="{{ strtolower($product->name) }}" data-category="{{ strtolower($product->category->name ?? '') }}">
                            <div class="card h-100 product-card" data-product-id="{{ $product->id }}" style="cursor: pointer;">
                                <div class="card-body text-center">
                                    <div class="mb-2">
                                        @if($product->image)
                                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="img-fluid" style="max-height: 60px;">
                                        @else
                                            <i class="bi bi-box-seam display-6 text-muted"></i>
                                        @endif
                                    </div>
                                    <h6 class="card-title mb-1">{{ $product->name }}</h6>
                                    <p class="card-text text-muted small mb-1">{{ $product->category->name ?? 'No Category' }}</p>
                                    <p class="card-text">
                                        <strong class="text-primary">${{ number_format($product->price, 2) }}</strong>
                                    </p>
                                    @if($product->track_stock)
                                        <small class="text-muted">Stock: {{ $product->stock_quantity }}</small>
                                        @if($product->isLowStock())
                                            <br><small class="text-warning"><i class="bi bi-exclamation-triangle"></i> Low Stock</small>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Cart Section -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Current Sale</h5>
                </div>
                <div class="card-body">
                    <!-- Customer Selection -->
                    <div class="mb-3">
                        <label for="customer_id" class="form-label">Customer (Optional)</label>
                        <select class="form-select" id="customer_id" name="customer_id">
                            <option value="">Walk-in Customer</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Cart Items -->
                    <div class="cart-items mb-3" style="max-height: 300px; overflow-y: auto;">
                        <div id="cartEmpty" class="text-center text-muted py-4">
                            <i class="bi bi-cart display-4"></i>
                            <p class="mt-2">Cart is empty</p>
                        </div>
                        <div id="cartItems" style="display: none;"></div>
                    </div>

                    <!-- Cart Summary -->
                    <div class="border-top pt-3">
                        <div class="row mb-2">
                            <div class="col">Subtotal:</div>
                            <div class="col-auto">$<span id="subtotal">0.00</span></div>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <input type="number" class="form-control form-control-sm" id="discount_amount" placeholder="Discount" step="0.01" min="0">
                            </div>
                            <div class="col-auto">-$<span id="discount">0.00</span></div>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <input type="number" class="form-control form-control-sm" id="tax_amount" placeholder="Tax" step="0.01" min="0">
                            </div>
                            <div class="col-auto">+$<span id="tax">0.00</span></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col"><strong>Total:</strong></div>
                            <div class="col-auto"><strong>$<span id="total">0.00</span></strong></div>
                        </div>

                        <!-- Enhanced Payment Section -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label mb-0">Payment</label>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="splitPaymentBtn">
                                    <i class="bi bi-credit-card-2-front"></i> Split Payment
                                </button>
                            </div>
                            
                            <!-- Quick Payment Buttons -->
                            <div class="row g-2 mb-3" id="quickPaymentButtons">
                                <div class="col-6">
                                    <button type="button" class="btn btn-success w-100 quick-pay-btn" data-method="cash">
                                        <i class="bi bi-cash-coin"></i> Cash
                                    </button>
                                </div>
                                <div class="col-6">
                                    <button type="button" class="btn btn-primary w-100 quick-pay-btn" data-method="card">
                                        <i class="bi bi-credit-card"></i> Card
                                    </button>
                                </div>
                            </div>

                            <!-- Single Payment Form (Default) -->
                            <div id="singlePaymentForm">
                                <div class="mb-3">
                                    <label for="payment_method" class="form-label">Payment Method</label>
                                    <select class="form-select" id="payment_method" name="payment_method">
                                        <option value="">Select Payment Method</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="paid_amount" class="form-label">Amount Paid</label>
                                    <input type="number" class="form-control" id="paid_amount" step="0.01" min="0">
                                </div>

                                <div class="mb-3" id="referenceSection" style="display: none;">
                                    <label for="reference_number" class="form-label">Reference Number</label>
                                    <input type="text" class="form-control" id="reference_number" placeholder="Card number, transaction ID, etc.">
                                </div>

                                <div class="mb-3" id="changeSection" style="display: none;">
                                    <div class="alert alert-info">
                                        <strong>Change: $<span id="change">0.00</span></strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Split Payment Summary -->
                            <div id="splitPaymentSummary" style="display: none;">
                                <div class="card">
                                    <div class="card-header py-2">
                                        <h6 class="mb-0">Payment Breakdown</h6>
                                    </div>
                                    <div class="card-body p-2">
                                        <div id="paymentBreakdown"></div>
                                        <hr class="my-2">
                                        <div class="d-flex justify-content-between">
                                            <span>Total Paid:</span>
                                            <strong>$<span id="totalPaid">0.00</span></strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Remaining:</span>
                                            <strong class="text-danger">$<span id="remainingBalance">0.00</span></strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="notes" rows="2"></textarea>
                        </div>

                        <!-- Action Buttons -->
                        <div class="action-buttons-section">
                            <!-- All Action Buttons in One Row -->
                            <div class="all-actions">
                                <div class="row g-2">
                                    <div class="col">
                                        <button type="button" class="btn w-100 action-btn process-btn" id="processSale" disabled style="background-color: #00D084; border-color: #00D084; color: white; font-weight: 500; padding: 10px 8px;">
                                            <i class="bi bi-check-circle me-1"></i>Process
                                        </button>
                                    </div>
                                    <div class="col">
                                        <button type="button" class="btn w-100 action-btn print-btn" id="printBill" disabled style="background-color: #6f42c1; border-color: #6f42c1; color: white; font-weight: 500; padding: 10px 8px;">
                                            <i class="bi bi-printer me-1"></i>Print
                                        </button>
                                    </div>
                                    <div class="col">
                                        <button type="button" class="btn w-100 action-btn hold-btn" id="holdSale" disabled style="background-color: #fd7e14; border-color: #fd7e14; color: white; font-weight: 500; padding: 10px 8px;">
                                            <i class="bi bi-pause-circle me-1"></i>Hold
                                        </button>
                                    </div>
                                    <div class="col">
                                        <button type="button" class="btn w-100 action-btn resume-btn" id="resumeSale" data-bs-toggle="modal" data-bs-target="#holdModal" style="background-color: #20c997; border-color: #20c997; color: white; font-weight: 500; padding: 10px 8px;">
                                            <i class="bi bi-play-circle me-1"></i>Resume
                                        </button>
                                    </div>
                                    <div class="col">
                                        <button type="button" class="btn w-100 action-btn clear-btn" id="clearCart" style="background-color: #dc3545; border-color: #dc3545; color: white; font-weight: 500; padding: 10px 8px;">
                                            <i class="bi bi-trash me-1"></i>Clear
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hold Sales Modal -->
<div class="modal fade" id="holdModal" tabindex="-1" aria-labelledby="holdModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="holdModalLabel">
                    <i class="bi bi-pause-circle me-2"></i>Held Sales
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="holdSalesList">
                    @if($held_sales->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($held_sales as $sale)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm bg-light rounded-circle d-flex align-items-center justify-content-center me-2">
                                                    <i class="bi bi-person text-muted"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-medium">{{ $sale->customer_name ?: 'Walk-in Customer' }}</div>
                                                    @if($sale->customer_phone)
                                                        <small class="text-muted">{{ $sale->customer_phone }}</small>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                @php
                                                    $items = $sale->items ?? [];
                                                    $itemCount = count($items);
                                                @endphp
                                                <span class="badge bg-primary">{{ $itemCount }} item{{ $itemCount > 1 ? 's' : '' }}</span>
                                                <div class="small text-muted mt-1">
                                                    @foreach(array_slice($items, 0, 2) as $item)
                                                        {{ $item['name'] }}{{ !$loop->last ? ', ' : '' }}
                                                    @endforeach
                                                    @if($itemCount > 2)
                                                        <span class="text-muted">+{{ $itemCount - 2 }} more</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-success">${{ number_format($sale->total_amount, 2) }}</div>
                                            @if($sale->discount_amount > 0)
                                                <small class="text-muted">Discount: ${{ number_format($sale->discount_amount, 2) }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $sale->created_at->format('M j, Y') }}</div>
                                            <small class="text-muted">{{ $sale->created_at->format('g:i A') }}</small>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-success" onclick="resumeHeldSale({{ $sale->id }})" title="Resume Sale">
                                                    <i class="bi bi-play-circle"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-info" onclick="printHeldSaleDocket({{ $sale->id }})" title="Print Docket">
                                                    <i class="bi bi-printer"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger" onclick="deleteHeldSale({{ $sale->id }})" title="Delete Sale">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-pause-circle display-4"></i>
                            <p class="mt-2">No held sales found</p>
                        </div>
                    @endif
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
/* Professional POS Button Styling */
.action-buttons-section {
    padding: 15px 0;
}

.all-actions .action-btn {
    transition: all 0.3s ease;
    border-radius: 6px;
    font-size: 13px;
    white-space: nowrap;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.all-actions .action-btn:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
}

/* Process Sale button styling */
.all-actions .process-btn {
    box-shadow: 0 2px 4px rgba(0, 208, 132, 0.2);
}

.all-actions .process-btn:hover:not(:disabled) {
    background-color: #00b574 !important;
    border-color: #00b574 !important;
    box-shadow: 0 4px 8px rgba(0, 208, 132, 0.3);
}

/* Specific button hover colors */
.all-actions .print-btn {
    box-shadow: 0 2px 4px rgba(111, 66, 193, 0.2);
}

.all-actions .print-btn:hover:not(:disabled) {
    background-color: #5a32a3 !important;
    border-color: #5a32a3 !important;
    box-shadow: 0 4px 8px rgba(111, 66, 193, 0.3);
}

.all-actions .hold-btn {
    box-shadow: 0 2px 4px rgba(253, 126, 20, 0.2);
}

.all-actions .hold-btn:hover:not(:disabled) {
    background-color: #e8590c !important;
    border-color: #e8590c !important;
    box-shadow: 0 4px 8px rgba(253, 126, 20, 0.3);
}

.all-actions .resume-btn {
    box-shadow: 0 2px 4px rgba(32, 201, 151, 0.2);
}

.all-actions .resume-btn:hover:not(:disabled) {
    background-color: #1aa179 !important;
    border-color: #1aa179 !important;
    box-shadow: 0 4px 8px rgba(32, 201, 151, 0.3);
}

.all-actions .clear-btn {
    box-shadow: 0 2px 4px rgba(220, 53, 69, 0.2);
}

.all-actions .clear-btn:hover:not(:disabled) {
    background-color: #bb2d3b !important;
    border-color: #bb2d3b !important;
    box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
}

/* Disabled state styling */
.action-buttons-section button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
    box-shadow: none !important;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .action-buttons-section {
        padding: 10px 0;
    }
    
    .all-actions .action-btn {
        padding: 8px 4px;
        font-size: 12px;
        height: 40px;
    }
}

@media (max-width: 576px) {
    .all-actions .action-btn {
        padding: 6px 2px;
        font-size: 10px;
        height: 35px;
    }
    
    .all-actions .action-btn i {
        margin-right: 0 !important;
    }
    
    .all-actions .action-btn .me-1 {
        display: none;
    }
}
</style>
@endpush

@push('scripts')
<script>
let cart = {};

$(document).ready(function() {
    // Sync cart with backend on page load
    syncCartWithBackend();
    
    // Product search
    $('#productSearch').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('.product-item').each(function() {
            const productName = $(this).data('name');
            const categoryName = $(this).data('category');
            if (productName.includes(searchTerm) || categoryName.includes(searchTerm)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // Product click - directly add to cart
    $('.product-card').click(function() {
        const productId = $(this).data('product-id');
        addToCart(productId, 1); // Add 1 quantity directly
    });

    // Payment amount change
    $('#paid_amount').on('input', function() {
        calculateChange();
    });

    // Discount and tax change
    $('#discount_amount, #tax_amount').on('input', function() {
        updateCartSummary();
    });

    // Process sale
    $('#processSale').click(function() {
        processSale();
    });

    // Clear cart
    $('#clearCart').click(function() {
        if (confirm('Are you sure you want to clear the cart?')) {
            clearCart();
        }
    });

    // Hold sale
    $('#holdSale').click(function() {
        holdSale();
    });

    // Print customer bill
    $('#printBill').click(function() {
        printCurrentSaleBill();
    });

    // Resume sale modal
    $('#holdModal').on('show.bs.modal', function() {
        loadHeldSales();
    });

    // Initialize keyboard shortcuts
    initKeyboardShortcuts();
});

// Keyboard Shortcuts Implementation
function initKeyboardShortcuts() {
    let isShortcutEnabled = true;
    
    // Show keyboard shortcuts help
    function showShortcutsHelp() {
        const helpModal = `
            <div class="modal fade" id="shortcutsModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="bi bi-keyboard me-2"></i>Keyboard Shortcuts
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-12">
                                    <h6 class="text-primary">Cart Actions</h6>
                                    <ul class="list-unstyled">
                                        <li><kbd>F1</kbd> - Process Sale</li>
                                        <li><kbd>F2</kbd> - Hold Sale</li>
                                        <li><kbd>F3</kbd> - Resume Sale</li>
                                        <li><kbd>F4</kbd> - Clear Cart</li>
                                        <li><kbd>F5</kbd> - Print Receipt</li>
                                    </ul>
                                    
                                    <h6 class="text-primary mt-3">Navigation</h6>
                                    <ul class="list-unstyled">
                                        <li><kbd>Ctrl + F</kbd> - Focus Search</li>
                                        <li><kbd>Ctrl + C</kbd> - Focus Customer</li>
                                        <li><kbd>Ctrl + P</kbd> - Focus Payment Amount</li>
                                        <li><kbd>Ctrl + D</kbd> - Focus Discount</li>
                                        <li><kbd>Ctrl + T</kbd> - Focus Tax</li>
                                    </ul>
                                    
                                    <h6 class="text-primary mt-3">Payment Methods</h6>
                                    <ul class="list-unstyled">
                                        <li><kbd>Alt + 1</kbd> - Cash</li>
                                        <li><kbd>Alt + 2</kbd> - Card</li>
                                        <li><kbd>Alt + 3</kbd> - Mobile Payment</li>
                                        <li><kbd>Alt + 4</kbd> - Bank Transfer</li>
                                    </ul>
                                    
                                    <h6 class="text-primary mt-3">Other</h6>
                                    <ul class="list-unstyled">
                                        <li><kbd>F12</kbd> - Toggle Shortcuts Help</li>
                                        <li><kbd>Esc</kbd> - Clear Search/Focus</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Remove existing modal if any
        $('#shortcutsModal').remove();
        
        // Add modal to body and show
        $('body').append(helpModal);
        $('#shortcutsModal').modal('show');
    }

    // Disable shortcuts when typing in input fields
    $('input, textarea, select').on('focus', function() {
        isShortcutEnabled = false;
    }).on('blur', function() {
        isShortcutEnabled = true;
    });

    // Main keyboard event handler
    $(document).on('keydown', function(e) {
        // Don't trigger shortcuts when typing in inputs (except for specific Ctrl combinations)
        if (!isShortcutEnabled && !e.ctrlKey && !e.altKey) {
            return;
        }

        // Function keys (F1-F12)
        if (e.which >= 112 && e.which <= 123) {
            e.preventDefault();
            
            switch(e.which) {
                case 112: // F1 - Process Sale
                    if (!$('#processSale').prop('disabled')) {
                        $('#processSale').click();
                        showShortcutFeedback('Processing Sale...');
                    }
                    break;
                case 113: // F2 - Hold Sale
                    if (!$('#holdSale').prop('disabled')) {
                        $('#holdSale').click();
                        showShortcutFeedback('Sale Held');
                    }
                    break;
                case 114: // F3 - Resume Sale
                    $('#resumeSale').click();
                    showShortcutFeedback('Opening Held Sales...');
                    break;
                case 115: // F4 - Clear Cart
                    $('#clearCart').click();
                    break;
                case 116: // F5 - Print Receipt
                    if (!$('#printBill').prop('disabled')) {
                        $('#printBill').click();
                        showShortcutFeedback('Printing Receipt...');
                    }
                    break;
                case 123: // F12 - Show shortcuts help
                    showShortcutsHelp();
                    break;
            }
        }

        // Ctrl combinations
        if (e.ctrlKey) {
            switch(e.which) {
                case 70: // Ctrl + F - Focus search
                    e.preventDefault();
                    $('#productSearch').focus().select();
                    showShortcutFeedback('Search focused');
                    break;
                case 67: // Ctrl + C - Focus customer
                    e.preventDefault();
                    $('#customer_id').focus();
                    showShortcutFeedback('Customer selection focused');
                    break;
                case 80: // Ctrl + P - Focus payment amount
                    e.preventDefault();
                    $('#paid_amount').focus().select();
                    showShortcutFeedback('Payment amount focused');
                    break;
                case 68: // Ctrl + D - Focus discount
                    e.preventDefault();
                    $('#discount_amount').focus().select();
                    showShortcutFeedback('Discount focused');
                    break;
                case 84: // Ctrl + T - Focus tax
                    e.preventDefault();
                    $('#tax_amount').focus().select();
                    showShortcutFeedback('Tax focused');
                    break;
            }
        }

        // Alt combinations for payment methods
        if (e.altKey) {
            switch(e.which) {
                case 49: // Alt + 1 - Cash
                    e.preventDefault();
                    $('#payment_method').val('cash');
                    showShortcutFeedback('Payment method: Cash');
                    break;
                case 50: // Alt + 2 - Card
                    e.preventDefault();
                    $('#payment_method').val('card');
                    showShortcutFeedback('Payment method: Card');
                    break;
                case 51: // Alt + 3 - Mobile Payment
                    e.preventDefault();
                    $('#payment_method').val('mobile');
                    showShortcutFeedback('Payment method: Mobile');
                    break;
                case 52: // Alt + 4 - Bank Transfer
                    e.preventDefault();
                    $('#payment_method').val('bank_transfer');
                    showShortcutFeedback('Payment method: Bank Transfer');
                    break;
            }
        }

        // Escape key
        if (e.which === 27) { // Esc
            $('#productSearch').val('').trigger('input');
            $('.product-item').show();
            $('input:focus, textarea:focus, select:focus').blur();
            showShortcutFeedback('Search cleared');
        }
    });

    // Show shortcut feedback
    function showShortcutFeedback(message) {
        // Remove existing feedback
        $('.shortcut-feedback').remove();
        
        // Create feedback element
        const feedback = $(`
            <div class="shortcut-feedback position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 9999;">
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="bi bi-keyboard me-2"></i>${message}
                </div>
            </div>
        `);
        
        $('body').append(feedback);
        
        // Auto remove after 2 seconds
        setTimeout(function() {
            feedback.fadeOut(300, function() {
                $(this).remove();
            });
        }, 2000);
    }

    // Show initial help hint
    setTimeout(function() {
        showShortcutFeedback('Press F12 for keyboard shortcuts help');
    }, 2000);
}

function addToCart(productId, quantity) {
    $.ajax({
        url: '{{ route("pos.add-item") }}',
        method: 'POST',
        data: {
            product_id: productId,
            quantity: quantity,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                cart = response.cart;
                updateCartDisplay();
                updateCartSummary();
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Error adding item to cart');
        }
    });
}

function removeFromCart(productId) {
    $.ajax({
        url: '{{ route("pos.remove-item") }}',
        method: 'POST',
        data: {
            product_id: productId,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                cart = response.cart;
                updateCartDisplay();
                updateCartSummary();
            }
        }
    });
}

function updateQuantity(productId, quantity) {
    $.ajax({
        url: '{{ route("pos.update-quantity") }}',
        method: 'POST',
        data: {
            product_id: productId,
            quantity: quantity,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                cart = response.cart;
                updateCartDisplay();
                updateCartSummary();
            } else {
                alert(response.message);
            }
        }
    });
}

function updateCartDisplay() {
    const cartItems = $('#cartItems');
    const cartEmpty = $('#cartEmpty');
    
    if (Object.keys(cart).length === 0) {
        cartItems.hide();
        cartEmpty.show();
        $('#processSale').prop('disabled', true);
        $('#holdSale').prop('disabled', true);
        $('#printBill').prop('disabled', true);
    } else {
        cartEmpty.hide();
        cartItems.show();
        $('#processSale').prop('disabled', false);
        $('#holdSale').prop('disabled', false);
        $('#printBill').prop('disabled', false);
        
        let html = '';
        for (const [productId, item] of Object.entries(cart)) {
            html += `
                <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                    <div class="flex-grow-1">
                        <div class="fw-bold">${item.name}</div>
                        <small class="text-muted">$${parseFloat(item.price).toFixed(2)} each</small>
                    </div>
                    <div class="d-flex align-items-center">
                        <input type="number" class="form-control form-control-sm me-2" 
                               style="width: 60px;" value="${item.quantity}" min="1"
                               onchange="updateQuantity(${productId}, this.value)">
                        <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${productId})">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <div class="ms-2">
                        <strong>$${parseFloat(item.total).toFixed(2)}</strong>
                    </div>
                </div>
            `;
        }
        cartItems.html(html);
    }
}

function updateCartSummary() {
    let subtotal = 0;
    for (const item of Object.values(cart)) {
        subtotal += parseFloat(item.total);
    }
    
    const discount = parseFloat($('#discount_amount').val()) || 0;
    const tax = parseFloat($('#tax_amount').val()) || 0;
    const total = subtotal - discount + tax;
    
    $('#subtotal').text(subtotal.toFixed(2));
    $('#discount').text(discount.toFixed(2));
    $('#tax').text(tax.toFixed(2));
    $('#total').text(total.toFixed(2));
    
    calculateChange();
}

function calculateChange() {
    const total = parseFloat($('#total').text());
    const paid = parseFloat($('#paid_amount').val()) || 0;
    const change = paid - total;
    
    if (paid > 0 && change >= 0) {
        $('#change').text(change.toFixed(2));
        $('#changeSection').show();
    } else {
        $('#changeSection').hide();
    }
}

function processSale() {
    const total = parseFloat($('#total').text());
    const paid = parseFloat($('#paid_amount').val()) || 0;
    
    if (paid < total) {
        alert('Insufficient payment amount');
        return;
    }
    
    if (Object.keys(cart).length === 0) {
        alert('Cart is empty');
        return;
    }
    
    const saleData = {
        customer_id: $('#customer_id').val() || null,
        payment_method: $('#payment_method').val(),
        paid_amount: paid,
        discount_amount: parseFloat($('#discount_amount').val()) || 0,
        tax_amount: parseFloat($('#tax_amount').val()) || 0,
        notes: $('#notes').val(),
        _token: '{{ csrf_token() }}'
    };
    
    $('#processSale').prop('disabled', true).html('<i class="bi bi-hourglass-split me-2"></i>Processing...');
    
    $.ajax({
        url: '{{ route("pos.process-sale") }}',
        method: 'POST',
        data: saleData,
        success: function(response) {
            if (response.success) {
                alert('Sale completed successfully!');
                window.open('{{ route("pos.receipt", ":id") }}'.replace(':id', response.sale_id), '_blank');
                clearCart();
                
                // Refresh held sales list if modal is open (in case any held sales were cleaned up)
                if ($('#holdModal').hasClass('show')) {
                    loadHeldSales();
                }
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Error processing sale');
        },
        complete: function() {
            $('#processSale').prop('disabled', false).html('<i class="bi bi-check-circle me-2"></i>Process Sale');
        }
    });
}

function clearCart() {
    cart = {};
    updateCartDisplay();
    updateCartSummary();
    $('#customer_id').val('');
    $('#discount_amount').val('');
    $('#tax_amount').val('');
    $('#paid_amount').val('');
    $('#notes').val('');
    $('#changeSection').hide();
}

function syncCartWithBackend() {
    $.ajax({
        url: '{{ route("pos.get-cart") }}',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                // Update frontend cart with backend cart to ensure sync
                cart = response.cart || {};
                updateCartDisplay();
                updateCartSummary();
            }
        },
        error: function() {
            console.log('Error syncing cart with backend');
        }
    });
}

function holdSale() {
    if (Object.keys(cart).length === 0) {
        alert('Cart is empty');
        return;
    }

    const holdData = {
        cart: cart,
        customer_id: $('#customer_id').val() || null,
        discount_amount: parseFloat($('#discount_amount').val()) || 0,
        tax_amount: parseFloat($('#tax_amount').val()) || 0,
        notes: $('#notes').val(),
        _token: '{{ csrf_token() }}'
    };

    $.ajax({
        url: '{{ route("pos.hold-sale") }}',
        method: 'POST',
        data: holdData,
        success: function(response) {
            if (response.success) {
                alert('Sale held successfully!');
                clearCart();
                
                // Refresh the held sales list so the new held sale appears immediately
                loadHeldSales();
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Error holding sale');
        }
    });
}

function loadHeldSales() {
    $.ajax({
        url: '{{ route("pos.held-sales") }}',
        method: 'GET',
        cache: false, // Prevent caching
        data: {
            '_t': Date.now() // Cache busting parameter
        },
        success: function(response) {
            if (response.success) {
                displayHeldSales(response.held_sales);
            }
        },
        error: function() {
            alert('Error loading held sales');
        }
    });
}

function displayHeldSales(heldSales) {
    const container = $('#holdSalesList');
    
    if (heldSales.length === 0) {
        container.html(`
            <div class="text-center text-muted py-4">
                <i class="bi bi-pause-circle display-4"></i>
                <p class="mt-2">No held sales found</p>
            </div>
        `);
        return;
    }

    let html = '';
    heldSales.forEach(function(sale) {
        // sale.sale_data is already an object from the JSON response, no need to parse again
        const saleData = typeof sale.sale_data === 'string' ? JSON.parse(sale.sale_data) : sale.sale_data;
        const itemCount = Object.keys(saleData.cart).length;
        const total = Object.values(saleData.cart).reduce((sum, item) => sum + parseFloat(item.total), 0);
        
        html += `
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="card-title">Hold #${sale.id}</h6>
                            <p class="card-text text-muted mb-1">
                                <small><i class="bi bi-clock me-1"></i>${new Date(sale.created_at).toLocaleString()}</small>
                            </p>
                            <p class="card-text">
                                <span class="badge bg-secondary me-2">${itemCount} items</span>
                                <strong>$${total.toFixed(2)}</strong>
                            </p>
                            ${saleData.customer_id ? `<p class="card-text"><small class="text-muted">Customer: ${saleData.customer_name || 'Selected'}</small></p>` : ''}
                        </div>
                        <div>
                            <button class="btn btn-primary btn-sm me-2" onclick="resumeHeldSale(${sale.id})">
                                <i class="bi bi-play-circle me-1"></i>Resume
                            </button>
                            <button class="btn btn-outline-danger btn-sm" onclick="deleteHeldSale(${sale.id})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.html(html);
}

function resumeHeldSale(holdId) {
    $.ajax({
        url: '{{ route("pos.resume-sale", ":id") }}'.replace(':id', holdId),
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                const saleData = response.sale_data;
                
                cart = saleData.cart || {};
                $('#customer_id').val(saleData.customer_id || '');
                $('#discount_amount').val(saleData.discount_amount || '');
                $('#tax_amount').val(saleData.tax_amount || '');
                $('#notes').val(saleData.notes || '');
                
                // Debug: Log cart contents
                console.log('Resumed cart contains', Object.keys(cart).length, 'items:', cart);
                
                updateCartDisplay();
                updateCartSummary();
                
                // Refresh the held sales list to remove the resumed sale
                loadHeldSales();
                
                $('#holdModal').modal('hide');
                alert('Sale resumed successfully!');
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Error resuming sale');
        }
    });
}

function deleteHeldSale(holdId) {
    if (confirm('Are you sure you want to delete this held sale?')) {
        $.ajax({
            url: '{{ route("pos.delete-held-sale", ":id") }}'.replace(':id', holdId),
            method: 'DELETE',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    loadHeldSales(); // Refresh the list
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                alert('Error deleting held sale');
            }
        });
    }
}

function printCurrentSaleBill() {
    if (Object.keys(cart).length === 0) {
        alert('Cart is empty. Add items to print a bill.');
        return;
    }

    // Get current sale data
    const customerSelect = $('#customer_id');
    const customerName = customerSelect.val() ? customerSelect.find('option:selected').text() : 'Walk-in Customer';
    const discount = parseFloat($('#discount_amount').val()) || 0;
    const tax = parseFloat($('#tax_amount').val()) || 0;
    const notes = $('#notes').val() || '';
    
    // Calculate totals
    let subtotal = 0;
    for (const item of Object.values(cart)) {
        subtotal += parseFloat(item.total);
    }
    const total = subtotal - discount + tax;
    
    const currentDate = new Date();
    
    // Create print content
    const printContent = `
        <div style="width: 300px; font-family: 'Courier New', monospace; font-size: 12px; line-height: 1.4;">
            <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px;">
                <h2 style="margin: 0; font-size: 16px;">TRACKPOS</h2>
                <p style="margin: 2px 0; font-size: 10px;">Point of Sale System</p>
                <p style="margin: 2px 0; font-size: 10px;">CUSTOMER BILL</p>
            </div>
            
            <div style="margin-bottom: 10px;">
                <p style="margin: 2px 0;"><strong>Date:</strong> ${currentDate.toLocaleDateString()}</p>
                <p style="margin: 2px 0;"><strong>Time:</strong> ${currentDate.toLocaleTimeString()}</p>
                <p style="margin: 2px 0;"><strong>Customer:</strong> ${customerName}</p>
                <p style="margin: 2px 0;"><strong>Status:</strong> PENDING PAYMENT</p>
            </div>
            
            <div style="border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 10px 0; margin: 10px 0;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="text-align: left; padding: 2px 0; border-bottom: 1px solid #000;">Item</th>
                            <th style="text-align: center; padding: 2px 0; border-bottom: 1px solid #000;">Qty</th>
                            <th style="text-align: right; padding: 2px 0; border-bottom: 1px solid #000;">Price</th>
                            <th style="text-align: right; padding: 2px 0; border-bottom: 1px solid #000;">Total</th>
                        </tr>
                    </thead>
                    <tbody>`;
    
    // Add cart items
    for (const [productId, item] of Object.entries(cart)) {
        printContent += `
                        <tr>
                            <td style="padding: 2px 0; max-width: 120px; word-wrap: break-word;">${item.name}</td>
                            <td style="text-align: center; padding: 2px 0;">${item.quantity}</td>
                            <td style="text-align: right; padding: 2px 0;">$${parseFloat(item.price).toFixed(2)}</td>
                            <td style="text-align: right; padding: 2px 0;">$${parseFloat(item.total).toFixed(2)}</td>
                        </tr>`;
    }
    
    printContent += `
                    </tbody>
                </table>
            </div>
            
            <div style="margin-top: 10px;">
                <div style="display: flex; justify-content: space-between; margin: 2px 0;">
                    <span>Subtotal:</span>
                    <span>$${subtotal.toFixed(2)}</span>
                </div>
                ${discount > 0 ? `
                <div style="display: flex; justify-content: space-between; margin: 2px 0;">
                    <span>Discount:</span>
                    <span>-$${discount.toFixed(2)}</span>
                </div>` : ''}
                ${tax > 0 ? `
                <div style="display: flex; justify-content: space-between; margin: 2px 0;">
                    <span>Tax:</span>
                    <span>+$${tax.toFixed(2)}</span>
                </div>` : ''}
                <div style="display: flex; justify-content: space-between; margin: 5px 0; padding-top: 5px; border-top: 1px dashed #000; font-weight: bold; font-size: 14px;">
                    <span>TOTAL:</span>
                    <span>$${total.toFixed(2)}</span>
                </div>
            </div>
            
            ${notes ? `
            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #000;">
                <p style="margin: 2px 0;"><strong>Notes:</strong></p>
                <p style="margin: 2px 0; font-size: 10px;">${notes}</p>
            </div>` : ''}
            
            <div style="text-align: center; margin-top: 15px; padding-top: 10px; border-top: 1px dashed #000; font-size: 10px;">
                <p style="margin: 2px 0;">*** CUSTOMER BILL ***</p>
                <p style="margin: 2px 0;">This is not a receipt</p>
                <p style="margin: 2px 0;">Payment required to complete sale</p>
                <p style="margin: 2px 0;">Printed: ${currentDate.toLocaleDateString()} ${currentDate.toLocaleTimeString()}</p>
            </div>
        </div>
    `;
    
    // Create and open print window
    const printWindow = window.open('', '_blank', 'width=400,height=600');
    printWindow.document.write(`
        <html>
            <head>
                <title>Customer Bill - ${currentDate.toLocaleDateString()}</title>
                <style>
                    body { margin: 0; padding: 20px; }
                    @media print {
                        body { margin: 0; padding: 0; }
                        @page { margin: 0; }
                    }
                </style>
            </head>
            <body>
                ${printContent}
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
}

function printHeldSaleDocket(saleId) {
    // Find the held sale data
    const heldSalesData = @json($held_sales);
    const sale = heldSalesData.find(s => s.id === saleId);
    
    if (!sale) {
        alert('Sale data not found');
        return;
    }

    const items = sale.items;
    const currentDate = new Date();
    
    // Create print content
    const printContent = `
        <div style="width: 300px; font-family: 'Courier New', monospace; font-size: 12px; line-height: 1.4;">
            <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px;">
                <h2 style="margin: 0; font-size: 16px;">TRACKPOS</h2>
                <p style="margin: 2px 0; font-size: 10px;">Point of Sale System</p>
                <p style="margin: 2px 0; font-size: 10px;">HELD SALE DOCKET</p>
            </div>
            
            <div style="margin-bottom: 10px;">
                <p style="margin: 2px 0;"><strong>Sale ID:</strong> #${sale.id}</p>
                <p style="margin: 2px 0;"><strong>Date:</strong> ${new Date(sale.created_at).toLocaleDateString()}</p>
                <p style="margin: 2px 0;"><strong>Time:</strong> ${new Date(sale.created_at).toLocaleTimeString()}</p>
                <p style="margin: 2px 0;"><strong>Customer:</strong> ${sale.customer_name || 'Walk-in Customer'}</p>
                ${sale.customer_phone ? `<p style="margin: 2px 0;"><strong>Phone:</strong> ${sale.customer_phone}</p>` : ''}
                <p style="margin: 2px 0;"><strong>Status:</strong> HELD</p>
            </div>
            
            <div style="border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 10px 0; margin: 10px 0;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="text-align: left; padding: 2px 0; border-bottom: 1px solid #000;">Item</th>
                            <th style="text-align: center; padding: 2px 0; border-bottom: 1px solid #000;">Qty</th>
                            <th style="text-align: right; padding: 2px 0; border-bottom: 1px solid #000;">Price</th>
                            <th style="text-align: right; padding: 2px 0; border-bottom: 1px solid #000;">Total</th>
                        </tr>
                    </thead>
                    <tbody>`;
    
    items.forEach(item => {
        printContent += `
                        <tr>
                            <td style="padding: 2px 0; max-width: 120px; word-wrap: break-word;">${item.name}</td>
                            <td style="text-align: center; padding: 2px 0;">${item.quantity}</td>
                            <td style="text-align: right; padding: 2px 0;">$${parseFloat(item.price).toFixed(2)}</td>
                            <td style="text-align: right; padding: 2px 0;">$${(item.quantity * item.price).toFixed(2)}</td>
                        </tr>`;
    });
    
    printContent += `
                    </tbody>
                </table>
            </div>
            
            <div style="margin-top: 10px;">
                <div style="display: flex; justify-content: space-between; margin: 2px 0;">
                    <span>Subtotal:</span>
                    <span>$${parseFloat(sale.subtotal_amount).toFixed(2)}</span>
                </div>
                ${sale.discount_amount > 0 ? `
                <div style="display: flex; justify-content: space-between; margin: 2px 0;">
                    <span>Discount:</span>
                    <span>-$${parseFloat(sale.discount_amount).toFixed(2)}</span>
                </div>` : ''}
                ${sale.tax_amount > 0 ? `
                <div style="display: flex; justify-content: space-between; margin: 2px 0;">
                    <span>Tax:</span>
                    <span>+$${parseFloat(sale.tax_amount).toFixed(2)}</span>
                </div>` : ''}
                <div style="display: flex; justify-content: space-between; margin: 5px 0; padding-top: 5px; border-top: 1px dashed #000; font-weight: bold; font-size: 14px;">
                    <span>TOTAL:</span>
                    <span>$${parseFloat(sale.total_amount).toFixed(2)}</span>
                </div>
            </div>
            
            ${sale.notes ? `
            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #000;">
                <p style="margin: 2px 0;"><strong>Notes:</strong></p>
                <p style="margin: 2px 0; font-size: 10px;">${sale.notes}</p>
            </div>` : ''}
            
            <div style="text-align: center; margin-top: 15px; padding-top: 10px; border-top: 1px dashed #000; font-size: 10px;">
                <p style="margin: 2px 0;">*** HELD SALE DOCKET ***</p>
                <p style="margin: 2px 0;">This is not a receipt</p>
                <p style="margin: 2px 0;">Sale must be completed for payment</p>
                <p style="margin: 2px 0;">Printed: ${currentDate.toLocaleDateString()} ${currentDate.toLocaleTimeString()}</p>
            </div>
        </div>
    `;
    
    // Create and open print window
    const printWindow = window.open('', '_blank', 'width=400,height=600');
    printWindow.document.write(`
        <html>
            <head>
                <title>Held Sale Docket #${sale.id}</title>
                <style>
                    body { margin: 0; padding: 20px; }
                    @media print {
                        body { margin: 0; padding: 0; }
                        @page { margin: 0; }
                    }
                </style>
            </head>
            <body>
                ${printContent}
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
}
</script>

<!-- Split Payment Modal -->
<div class="modal fade" id="splitPaymentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Split Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-8">
                        <!-- Payment Methods Grid -->
                        <div class="mb-4">
                            <h6>Select Payment Method</h6>
                            <div class="row g-2" id="paymentMethodsGrid">
                                <!-- Payment methods will be loaded here -->
                            </div>
                        </div>

                        <!-- Payment Form -->
                        <div id="splitPaymentForm" style="display: none;">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Add Payment</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Payment Method</label>
                                                <div class="d-flex align-items-center">
                                                    <span id="selectedMethodIcon" class="me-2"></span>
                                                    <span id="selectedMethodName"></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="splitAmount" class="form-label">Amount</label>
                                                <input type="number" class="form-control" id="splitAmount" step="0.01" min="0.01">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3" id="splitReferenceSection" style="display: none;">
                                        <label for="splitReference" class="form-label">Reference Number</label>
                                        <input type="text" class="form-control" id="splitReference" placeholder="Card number, transaction ID, etc.">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="splitNotes" class="form-label">Notes (Optional)</label>
                                        <input type="text" class="form-control" id="splitNotes" placeholder="Additional notes">
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-primary" id="addPaymentBtn">
                                            <i class="bi bi-plus-circle"></i> Add Payment
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="cancelPaymentBtn">Cancel</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <!-- Payment Summary -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Payment Summary</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span>Total Amount:</span>
                                        <strong>$<span id="modalTotal">0.00</span></strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Total Paid:</span>
                                        <strong class="text-success">$<span id="modalTotalPaid">0.00</span></strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Remaining:</span>
                                        <strong class="text-danger">$<span id="modalRemaining">0.00</span></strong>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div id="modalPaymentList">
                                    <p class="text-muted text-center">No payments added yet</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="completeSplitPayment" disabled>
                    <i class="bi bi-check-circle"></i> Complete Payment
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Payment system variables
let paymentMethods = [];
let splitPayments = [];
let selectedPaymentMethod = null;

// Load payment methods on page load
$(document).ready(function() {
    loadPaymentMethods();
    initializePaymentSystem();
});

function loadPaymentMethods() {
    $.get('/api/payments/methods', function(response) {
        if (response.success) {
            paymentMethods = response.payment_methods;
            populatePaymentMethodSelect();
            populatePaymentMethodsGrid();
        }
    });
}

function populatePaymentMethodSelect() {
    const select = $('#payment_method');
    select.empty().append('<option value="">Select Payment Method</option>');
    
    paymentMethods.forEach(method => {
        select.append(`<option value="${method.id}" data-requires-reference="${method.requires_reference}">${method.name}</option>`);
    });
}

function populatePaymentMethodsGrid() {
    const grid = $('#paymentMethodsGrid');
    grid.empty();
    
    paymentMethods.forEach(method => {
        const methodCard = `
            <div class="col-md-6 col-lg-4">
                <div class="card payment-method-card h-100" data-method-id="${method.id}" style="cursor: pointer; border-color: ${method.color};">
                    <div class="card-body text-center p-3">
                        <i class="${method.icon}" style="font-size: 2rem; color: ${method.color};"></i>
                        <h6 class="mt-2 mb-1">${method.name}</h6>
                        <small class="text-muted">${method.type.replace('_', ' ').toUpperCase()}</small>
                        ${method.processing_fee_percentage > 0 ? `<div class="badge bg-warning mt-1">${method.processing_fee_percentage}% fee</div>` : ''}
                    </div>
                </div>
            </div>
        `;
        grid.append(methodCard);
    });
}

function initializePaymentSystem() {
    // Payment method selection change
    $('#payment_method').change(function() {
        const selectedOption = $(this).find('option:selected');
        const requiresReference = selectedOption.data('requires-reference');
        
        if (requiresReference) {
            $('#referenceSection').show();
        } else {
            $('#referenceSection').hide();
        }
    });

    // Quick payment buttons
    $('.quick-pay-btn').click(function() {
        const methodType = $(this).data('method');
        const method = paymentMethods.find(m => m.type === methodType);
        if (method) {
            $('#payment_method').val(method.id).trigger('change');
            $('#paid_amount').val($('#total').text()).trigger('input');
        }
    });

    // Split payment button
    $('#splitPaymentBtn').click(function() {
        splitPayments = [];
        updateModalSummary();
        $('#splitPaymentModal').modal('show');
    });

    // Payment method card selection in modal
    $(document).on('click', '.payment-method-card', function() {
        const methodId = $(this).data('method-id');
        selectedPaymentMethod = paymentMethods.find(m => m.id == methodId);
        
        // Highlight selected method
        $('.payment-method-card').removeClass('border-primary');
        $(this).addClass('border-primary');
        
        // Show payment form
        $('#selectedMethodIcon').html(`<i class="${selectedPaymentMethod.icon}" style="color: ${selectedPaymentMethod.color};"></i>`);
        $('#selectedMethodName').text(selectedPaymentMethod.name);
        
        if (selectedPaymentMethod.requires_reference) {
            $('#splitReferenceSection').show();
        } else {
            $('#splitReferenceSection').hide();
        }
        
        // Set suggested amount (remaining balance)
        const remaining = parseFloat($('#modalRemaining').text());
        $('#splitAmount').val(remaining > 0 ? remaining.toFixed(2) : '');
        
        $('#splitPaymentForm').show();
    });

    // Add payment button
    $('#addPaymentBtn').click(function() {
        const amount = parseFloat($('#splitAmount').val());
        const reference = $('#splitReference').val();
        const notes = $('#splitNotes').val();
        
        if (!selectedPaymentMethod || !amount || amount <= 0) {
            alert('Please select a payment method and enter a valid amount');
            return;
        }
        
        const remaining = parseFloat($('#modalRemaining').text());
        if (amount > remaining) {
            alert('Payment amount cannot exceed remaining balance');
            return;
        }
        
        // Add payment to list
        splitPayments.push({
            payment_method_id: selectedPaymentMethod.id,
            payment_method: selectedPaymentMethod,
            amount: amount,
            reference_number: reference,
            notes: notes
        });
        
        // Reset form
        $('#splitPaymentForm').hide();
        $('.payment-method-card').removeClass('border-primary');
        $('#splitAmount, #splitReference, #splitNotes').val('');
        selectedPaymentMethod = null;
        
        updateModalSummary();
    });

    // Cancel payment button
    $('#cancelPaymentBtn').click(function() {
        $('#splitPaymentForm').hide();
        $('.payment-method-card').removeClass('border-primary');
        selectedPaymentMethod = null;
    });

    // Complete split payment
    $('#completeSplitPayment').click(function() {
        if (splitPayments.length === 0) {
            alert('Please add at least one payment');
            return;
        }
        
        const remaining = parseFloat($('#modalRemaining').text());
        if (remaining > 0) {
            if (!confirm(`There is still $${remaining.toFixed(2)} remaining. Do you want to continue?`)) {
                return;
            }
        }
        
        // Apply split payments to main form
        applySplitPayments();
        $('#splitPaymentModal').modal('hide');
    });
}

function updateModalSummary() {
    const total = parseFloat($('#total').text());
    const totalPaid = splitPayments.reduce((sum, payment) => sum + payment.amount, 0);
    const remaining = total - totalPaid;
    
    $('#modalTotal').text(total.toFixed(2));
    $('#modalTotalPaid').text(totalPaid.toFixed(2));
    $('#modalRemaining').text(remaining.toFixed(2));
    
    // Update payment list
    const paymentList = $('#modalPaymentList');
    if (splitPayments.length === 0) {
        paymentList.html('<p class="text-muted text-center">No payments added yet</p>');
    } else {
        let listHtml = '';
        splitPayments.forEach((payment, index) => {
            listHtml += `
                <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                    <div>
                        <i class="${payment.payment_method.icon}" style="color: ${payment.payment_method.color};"></i>
                        <span class="ms-1">${payment.payment_method.name}</span>
                        ${payment.reference_number ? `<br><small class="text-muted">Ref: ${payment.reference_number}</small>` : ''}
                    </div>
                    <div class="text-end">
                        <strong>$${payment.amount.toFixed(2)}</strong>
                        <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="removeSplitPayment(${index})">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        });
        paymentList.html(listHtml);
    }
    
    // Enable/disable complete button
    $('#completeSplitPayment').prop('disabled', splitPayments.length === 0);
}

function removeSplitPayment(index) {
    splitPayments.splice(index, 1);
    updateModalSummary();
}

function applySplitPayments() {
    // Update the main payment summary
    $('#singlePaymentForm').hide();
    $('#splitPaymentSummary').show();
    
    let breakdownHtml = '';
    let totalPaid = 0;
    
    splitPayments.forEach(payment => {
        totalPaid += payment.amount;
        breakdownHtml += `
            <div class="d-flex justify-content-between align-items-center mb-1">
                <div>
                    <i class="${payment.payment_method.icon}" style="color: ${payment.payment_method.color};"></i>
                    <span class="ms-1">${payment.payment_method.name}</span>
                </div>
                <span>$${payment.amount.toFixed(2)}</span>
            </div>
        `;
    });
    
    $('#paymentBreakdown').html(breakdownHtml);
    $('#totalPaid').text(totalPaid.toFixed(2));
    
    const total = parseFloat($('#total').text());
    const remaining = total - totalPaid;
    $('#remainingBalance').text(remaining.toFixed(2));
    
    // Update the paid amount for the sale processing
    $('#paid_amount').val(totalPaid);
}

// Update the processSale function to handle split payments
function processSaleWithPayments() {
    const total = parseFloat($('#total').text());
    
    if (Object.keys(cart).length === 0) {
        alert('Cart is empty');
        return;
    }
    
    let payments = [];
    
    if (splitPayments.length > 0) {
        // Use split payments
        payments = splitPayments;
    } else {
        // Use single payment
        const paymentMethodId = $('#payment_method').val();
        const paidAmount = parseFloat($('#paid_amount').val()) || 0;
        const referenceNumber = $('#reference_number').val();
        
        if (!paymentMethodId) {
            alert('Please select a payment method');
            return;
        }
        
        if (paidAmount <= 0) {
            alert('Please enter a valid payment amount');
            return;
        }
        
        payments = [{
            payment_method_id: paymentMethodId,
            amount: paidAmount,
            reference_number: referenceNumber,
            notes: $('#notes').val()
        }];
    }
    
    // First create the sale
    const saleData = {
        customer_id: $('#customer_id').val() || null,
        items: Object.values(cart),
        discount_amount: parseFloat($('#discount_amount').val()) || 0,
        tax_amount: parseFloat($('#tax_amount').val()) || 0,
        notes: $('#notes').val()
    };
    
    $.post('/pos/process-sale', saleData, function(response) {
        if (response.success) {
            // Now process the payments
            const paymentData = {
                sale_id: response.sale.id,
                payments: payments
            };
            
            $.post('/api/payments/process', paymentData, function(paymentResponse) {
                if (paymentResponse.success) {
                    alert('Sale completed successfully!');
                    
                    // Print receipt if needed
                    if (confirm('Would you like to print the receipt?')) {
                        printReceipt(response.sale, paymentResponse.transactions);
                    }
                    
                    // Clear cart and reset form
                    clearCart();
                    resetPaymentForm();
                } else {
                    alert('Sale created but payment failed: ' + paymentResponse.message);
                }
            }).fail(function() {
                alert('Payment processing failed');
            });
        } else {
            alert('Sale processing failed: ' + response.message);
        }
    }).fail(function() {
        alert('Sale processing failed');
    });
}

function resetPaymentForm() {
    splitPayments = [];
    $('#singlePaymentForm').show();
    $('#splitPaymentSummary').hide();
    $('#payment_method').val('');
    $('#paid_amount').val('');
    $('#reference_number').val('');
    $('#referenceSection').hide();
    $('#changeSection').hide();
}

// Replace the original processSale function call
$('#processSale').off('click').on('click', function() {
    processSaleWithPayments();
});
</script>
@endpush