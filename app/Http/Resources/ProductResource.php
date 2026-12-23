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
            'code' => $this->code,
            'unit_price' => (string) $this->unit_price,
            'tax_percentage' => (string) $this->tax_percentage,
            'stock_on_hand' => (int) $this->stock_on_hand,
            'is_low_stock' => $this->stock_on_hand < (int) config('inventory.low_stock_threshold', 10),
        ];
    }
}
