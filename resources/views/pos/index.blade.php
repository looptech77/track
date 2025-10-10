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
                                <input type="text" class="form-control" id="productSearch" placeholder="Search products...">
                                <button class="btn btn-outline-secondary" type="button">
                                    <i class="bi bi-search"></i>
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

                        <!-- Payment -->
                        <div class="mb-3">
                            <label for="payment_method" class="form-label">Payment Method</label>
                            <select class="form-select" id="payment_method" name="payment_method">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="mobile">Mobile Payment</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="paid_amount" class="form-label">Amount Paid</label>
                            <input type="number" class="form-control" id="paid_amount" step="0.01" min="0">
                        </div>

                        <div class="mb-3" id="changeSection" style="display: none;">
                            <div class="alert alert-info">
                                <strong>Change: $<span id="change">0.00</span></strong>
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
});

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
@endpush