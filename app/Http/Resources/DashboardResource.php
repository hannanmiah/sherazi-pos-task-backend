<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_products' => $this['total_products'],
            'total_orders' => $this['total_orders'],
            'total_revenue' => $this['total_revenue'],
            'categories' => CategoryResource::collection(collect($this['categories'])),
            'top_products' => ProductResource::collection(collect($this['top_products'])),
        ];
    }
}
