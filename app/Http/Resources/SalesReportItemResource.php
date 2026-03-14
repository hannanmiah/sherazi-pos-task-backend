<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesReportItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_id' => $this->order_id,
            'product_name' => $this->product?->name,
            'qty' => $this->quantity,
            'total' => $this->quantity * (float) $this->unit_price,
            'customer' => $this->order?->customer?->name,
        ];
    }
}
