<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'subtotal' => (string) $this->subtotal,
            'tax_amount' => (string) $this->tax_amount,
            'grand_total' => (string) $this->grand_total,
            'amount_received' => $this->amount_received === null ? null : (string) $this->amount_received,
            'change_amount' => $this->change_amount === null ? null : (string) $this->change_amount,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
