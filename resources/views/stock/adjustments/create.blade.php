@extends('layouts.admin')

@section('title', 'Create Stock Adjustment')

@section('content')
<div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Create Stock Adjustment</h5>
                    <a href="{{ route('stock.adjustments.index') }}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>
                </div>
                <div class="card-body">
                    <form action="{{ route('stock.adjustments.store') }}" method="POST" id="adjustmentForm">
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
                                    <label for="location_id" class="form-label">Location <span class="text-danger">*</span></label>
                                    <select class="form-select @error('location_id') is-invalid @enderror" 
                                            id="location_id" name="location_id" required>
                                        <option value="">Select Location</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" {{ old('location_id') == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('location_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="reason" class="form-label">Reason <span class="text-danger">*</span></label>
                                    <select class="form-select @error('reason') is-invalid @enderror" 
                                            id="reason" name="reason" required>
                                        <option value="">Select Reason</option>
                                        @foreach($reasons as $key => $reason)
                                            <option value="{{ $key }}" {{ old('reason') == $key ? 'selected' : '' }}>
                                                {{ $reason }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('reason')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" 
                                              id="notes" name="notes" rows="3" placeholder="Optional notes...">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Adjustment Items</h6>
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
                                    <i class="bi bi-check-circle"></i> Create Adjustment
                                </button>
                                <a href="{{ route('stock.adjustments.index') }}" class="btn btn-secondary">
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
    <div class="card mb-3 adjustment-item">
        <div class="card-body">
            <div class="row align-items-end">
                <div class="col-md-4">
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
                    <label class="form-label">Current Stock</label>
                    <input type="text" class="form-control current-stock" readonly>
                    <input type="hidden" class="current-stock-hidden" name="items[INDEX][current_quantity]">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Adjustment <span class="text-danger">*</span></label>
                    <input type="number" class="form-control adjustment-qty" name="items[INDEX][adjustment_quantity]" 
                           step="0.01" placeholder="±0.00" required>
                    <small class="text-muted">Use negative for decrease</small>
                </div>
                <div class="col-md-2">
                    <label class="form-label">New Stock</label>
                    <input type="text" class="form-control new-stock" readonly>
                </div>
                <div class="col-md-2">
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

    // Add first item on load
    addItem();

    addItemBtn.addEventListener('click', addItem);

    function addItem() {
        const template = itemTemplate.content.cloneNode(true);
        const itemDiv = template.querySelector('.adjustment-item');
        
        // Replace INDEX with actual index
        itemDiv.innerHTML = itemDiv.innerHTML.replace(/INDEX/g, itemIndex);
        
        itemsContainer.appendChild(itemDiv);
        
        // Add event listeners to the new item
        setupItemEventListeners(itemDiv);
        
        itemIndex++;
    }

    function setupItemEventListeners(itemDiv) {
        const productSelect = itemDiv.querySelector('.product-select');
        const currentStockInput = itemDiv.querySelector('.current-stock');
        const currentStockHidden = itemDiv.querySelector('.current-stock-hidden');
        const adjustmentInput = itemDiv.querySelector('.adjustment-qty');
        const newStockInput = itemDiv.querySelector('.new-stock');
        const removeBtn = itemDiv.querySelector('.remove-item');

        productSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const currentStock = selectedOption.dataset.currentStock || 0;
            currentStockInput.value = currentStock;
            currentStockHidden.value = currentStock;
            calculateNewStock();
        });

        adjustmentInput.addEventListener('input', calculateNewStock);

        removeBtn.addEventListener('click', function() {
            if (itemsContainer.children.length > 1) {
                itemDiv.remove();
            } else {
                alert('At least one item is required.');
            }
        });

        function calculateNewStock() {
            const currentStock = parseFloat(currentStockInput.value) || 0;
            const adjustment = parseFloat(adjustmentInput.value) || 0;
            const newStock = currentStock + adjustment;
            newStockInput.value = newStock.toFixed(2);
            
            // Add visual feedback for negative stock
            if (newStock < 0) {
                newStockInput.classList.add('text-danger');
            } else {
                newStockInput.classList.remove('text-danger');
            }
        }
    }

    // Form validation
    document.getElementById('adjustmentForm').addEventListener('submit', function(e) {
        const items = itemsContainer.querySelectorAll('.adjustment-item');
        let hasValidItems = false;

        items.forEach(function(item) {
            const productSelect = item.querySelector('.product-select');
            const adjustmentInput = item.querySelector('.adjustment-qty');
            
            if (productSelect.value && adjustmentInput.value && adjustmentInput.value != 0) {
                hasValidItems = true;
            }
        });

        if (!hasValidItems) {
            e.preventDefault();
            alert('Please add at least one item with a valid product and non-zero adjustment quantity.');
        }
    });
});
</script>
@endpush