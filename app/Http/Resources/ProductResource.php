<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
/**
 * Ресурс товара (Product)
 *
 * Стандартный формат ответа для всех эндпоинтов, связанных с продуктами.
 * Используется в MenuController, OrderController и других местах.
 *
 * @see \App\Models\Product
 */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'slug'               => $this->slug,
            'description'        => $this->description,
            'price'              => (float) $this->price,
            'weight'             => $this->weight,
            'flavor'             => $this->flavor,
            'format'             => $this->format,
            'image'              => $this->image ? asset($this->image) : null,
            'is_new'             => (bool) $this->is_new,
            'is_promo'           => (bool) $this->is_promo,
            'max_order_quantity' => $this->max_order_quantity,
            'category'           => [
                'id'   => $this->category?->id,
                'name' => $this->category?->name,
            ],
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
