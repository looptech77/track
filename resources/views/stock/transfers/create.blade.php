@extends('layouts.admin')

@section('title', 'Create Stock Transfer')

@section('content')
<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Create Stock Transfer</h5>
                    <a href="{{ route('stock.transfers.index') }}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>
                </div>
                <div class="card-body">
                    <form action="{{ route('stock.transfers.store') }}" method="POST" id="transferForm">
                        @csrf
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control @error('date') is-invalid @enderror" 
                                           id="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required>
                                    @error('date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="code" class="form-label">Transfer Code</label>
                                    <input type="text" class="form-control" id="code" name="code" 
                                           value="{{ old('code', 'TRF-' . date('YmdHis')) }}" readonly>
                                    <small class="text-muted">Auto-generated transfer code</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="from_location_id" class="form-label">From Location <span class="text-danger">*</span></label>
                                    <select class="form-select @error('from_location_id') is-invalid @enderror" 
                                            id="from_location_id" name="from_location_id" required>
                                        <option value="">Select Source Location</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" {{ old('from_location_id') == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('from_location_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="to_location_id" class="form-label">To Location <span class="text-danger">*</span></label>
                                    <select class="form-select @error('to_location_id') is-invalid @enderror" 
                                            id="to_location_id" name="to_location_id" required>
                                        <option value="">Select Destination Location</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" {{ old('to_location_id') == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('to_location_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" 
                                              id="notes" name="notes" rows="3" placeholder="Optional transfer notes...">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Transfer Items</h6>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="addItemBtn">
                                <i class="bi bi-plus"></i> Add Item
                            </button>
                        </div>

                        <div id="itemsContainer">
                            <!-- Items will be added here dynamically -->
                        </div>

                        @error('items')
                            <div class="alert alert-danger">{{ $message }}</div>
                        @enderror

                        <div class="row mt-4">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Create Transfer
                                </button>
                                <a href="{{ route('stock.transfers.index') }}" class="btn btn-secondary">
                                    Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Item Template -->
<template id="itemTemplate">
    <div class="card mb-3 transfer-item">
        <div class="card-body">
            <div class="row align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Product <span class="text-danger">*</span></label>
                    <select class="form-select product-select" name="items[INDEX][product_id]" required>
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" data-current-stock="{{ $product->stock_quantity }}">
                                {{ $product->name }} ({{ $product->sku }}) - Stock: {{ $product->stock_quantity }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Available Stock</label>
                    <input type="text" class="form-control available-stock" readonly>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Transfer Qty <span class="text-danger">*</span></label>
                    <input type="number" class="form-control transfer-qty" name="items[INDEX][quantity]" 
                           min="0.01" step="0.01" placeholder="0.00" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Remaining Stock</label>
                    <input type="text" class="form-control remaining-stock" readonly>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm remove-item">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-12">
                    <label class="form-label">Item Notes</label>
                    <input type="text" class="form-control" name="items[INDEX][notes]" placeholder="Optional item notes...">
                </div>
            </div>
        </div>
    </div>
</template>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let itemIndex = 0;
    const itemsContainer = document.getElementById('itemsContainer');
    const addItemBtn = document.getElementById('addItemBtn');
    const itemTemplate = document.getElementById('itemTemplate');
    const fromLocationSelect = document.getElementById('from_location_id');
    const toLocationSelect = document.getElementById('to_location_id');

    // Add first item on load
    addItem();

    addItemBtn.addEventListener('click', addItem);

    // Prevent selecting same location for from and to
    fromLocationSelect.addEventListener('change', updateLocationOptions);
    toLocationSelect.addEventListener('change', updateLocationOptions);

    function updateLocationOptions() {
        const fromValue = fromLocationSelect.value;
        const toValue = toLocationSelect.value;

        // Disable selected option in the other dropdown
        Array.from(fromLocationSelect.options).forEach(option => {
            option.disabled = option.value === toValue && option.value !== '';
        });

        Array.from(toLocationSelect.options).forEach(option => {
            option.disabled = option.value === fromValue && option.value !== '';
        });
    }

    function addItem() {
        const template = itemTemplate.content.cloneNode(true);
        const itemDiv = template.querySelector('.transfer-item');
        
        // Replace INDEX with actual index
        itemDiv.innerHTML = itemDiv.innerHTML.replace(/INDEX/g, itemIndex);
        
        itemsContainer.appendChild(itemDiv);
        
        // Add event listeners to the new item
        setupItemEventListeners(itemDiv);
        
        itemIndex++;
    }

    function setupItemEventListeners(itemDiv) {
        const productSelect = itemDiv.querySelector('.product-select');
        const availableStockInput = itemDiv.querySelector('.available-stock');
        const transferQtyInput = itemDiv.querySelector('.transfer-qty');
        const remainingStockInput = itemDiv.querySelector('.remaining-stock');
        const removeBtn = itemDiv.querySelector('.remove-item');

        productSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const availableStock = selectedOption.dataset.currentStock || 0;
            availableStockInput.value = availableStock;
            transferQtyInput.max = availableStock;
            calculateRemainingStock();
        });

        transferQtyInput.addEventListener('input', calculateRemainingStock);

        removeBtn.addEventListener('click', function() {
            if (itemsContainer.children.length > 1) {
                itemDiv.remove();
            } else {
                alert('At least one item is required.');
            }
        });

        function calculateRemainingStock() {
            const availableStock = parseFloat(availableStockInput.value) || 0;
            const transferQty = parseFloat(transferQtyInput.value) || 0;
            const remainingStock = availableStock - transferQty;
            remainingStockInput.value = remainingStock.toFixed(2);
            
            // Add visual feedback for insufficient stock
            if (remainingStock < 0) {
                remainingStockInput.classList.add('text-danger');
                transferQtyInput.classList.add('is-invalid');
            } else {
                remainingStockInput.classList.remove('text-danger');
                transferQtyInput.classList.remove('is-invalid');
            }
        }
    }

    // Form validation
    document.getElementById('transferForm').addEventListener('submit', function(e) {
        const items = itemsContainer.querySelectorAll('.transfer-item');
        let hasValidItems = false;
        let hasInvalidStock = false;

        items.forEach(function(item) {
            const productSelect = item.querySelector('.product-select');
            const transferQtyInput = item.querySelector('.transfer-qty');
            const availableStockInput = item.querySelector('.available-stock');
            
            if (productSelect.value && transferQtyInput.value && transferQtyInput.value > 0) {
                hasValidItems = true;
                
                const availableStock = parseFloat(availableStockInput.value) || 0;
                const transferQty = parseFloat(transferQtyInput.value) || 0;
                
                if (transferQty > availableStock) {
                    hasInvalidStock = true;
                }
            }
        });

        if (!hasValidItems) {
            e.preventDefault();
            alert('Please add at least one item with a valid product and transfer quantity.');
            return;
        }

        if (hasInvalidStock) {
            e.preventDefault();
            alert('Transfer quantity cannot exceed available stock for any item.');
            return;
        }

        // Check if from and to locations are different
        if (fromLocationSelect.value === toLocationSelect.value) {
            e.preventDefault();
            alert('Source and destination locations must be different.');
            return;
        }
    });
});
</script>
@endpush