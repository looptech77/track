<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create sales');
    }

    public function rules(): array
    {
        return [
            'customer_id' => 'nullable|exists:customers,id',
            'store_id' => 'required|exists:stores,id',
            'currency_id' => 'nullable|exists:currencies,id',
            'payment_method' => 'required|in:cash,card,bank_transfer,mobile_money,other',
            'payment_status' => 'required|in:pending,paid,partial,refunded',
            'notes' => 'nullable|string|max:1000',
            'discount_amount' => 'nullable|numeric|min:0|max:999999.99',
            'tax_amount' => 'nullable|numeric|min:0|max:999999.99',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:10000',
            'items.*.price' => 'required|numeric|min:0|max:999999.99',
            'items.*.discount' => 'nullable|numeric|min:0|max:100',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100'
        ];
    }

    public function messages(): array
    {
        return [
            'store_id.required' => 'Store is required.',
            'payment_method.required' => 'Payment method is required.',
            'payment_status.required' => 'Payment status is required.',
            'items.required' => 'At least one item is required.',
            'items.min' => 'At least one item is required.',
            'items.*.product_id.required' => 'Product is required for each item.',
            'items.*.product_id.exists' => 'Selected product does not exist.',
            'items.*.quantity.required' => 'Quantity is required for each item.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
            'items.*.price.required' => 'Price is required for each item.',
            'items.*.price.numeric' => 'Price must be a valid number.'
        ];
    }

    protected function prepareForValidation(): void
    {
        // Set default store if not provided
        if (!$this->has('store_id') && auth()->user()) {
            $defaultStore = auth()->user()->stores()->first();
            if ($defaultStore) {
                $this->merge(['store_id' => $defaultStore->id]);
            }
        }

        // Set default currency if not provided
        if (!$this->has('currency_id') && auth()->user()) {
            $preferredCurrency = auth()->user()->preferredCurrency;
            if ($preferredCurrency) {
                $this->merge(['currency_id' => $preferredCurrency->id]);
            }
        }
    }
}