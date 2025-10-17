<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'price' => $this->price,
            'cost' => $this->cost,
            'min_stock' => $this->min_stock,
            'max_stock' => $this->max_stock,
            'is_active' => $this->is_active,
            'image_url' => $this->image ? asset('storage/' . $this->image) : null,
            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                ];
            }),
            'supplier' => $this->whenLoaded('supplier', function () {
                return [
                    'id' => $this->supplier->id,
                    'name' => $this->supplier->name,
                ];
            }),
            'currency' => $this->whenLoaded('currency', function () {
                return [
                    'id' => $this->currency->id,
                    'code' => $this->currency->code,
                    'symbol' => $this->currency->symbol,
                ];
            }),
            'taxes' => $this->whenLoaded('taxes', function () {
                return $this->taxes->map(function ($tax) {
                    return [
                        'id' => $tax->id,
                        'name' => $tax->name,
                        'rate' => $tax->rate,
                    ];
                });
            }),
            'current_stock' => $this->when(
                $request->has('include_stock'),
                function () use ($request) {
                    $storeId = $request->get('store_id');
                    return $this->getCurrentStock($storeId);
                }
            ),
            'stock_movements' => $this->whenLoaded('stockMovements', function () {
                return $this->stockMovements->map(function ($movement) {
                    return [
                        'id' => $movement->id,
                        'type' => $movement->type,
                        'quantity' => $movement->quantity,
                        'notes' => $movement->notes,
                        'created_at' => $movement->created_at->toISOString(),
                        'store' => [
                            'id' => $movement->store->id,
                            'name' => $movement->store->name,
                        ],
                    ];
                });
            }),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}