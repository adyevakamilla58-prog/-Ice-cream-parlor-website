<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Модель Товара (Десерт)
 *
 * Основная сущность каталога.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property float $price
 * @property string|null $format (scoops, cake, etc.)
 * @property bool $is_new
 * @property bool $is_promo
 * @property bool $is_active
 */

class Product extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_new' => 'boolean',
        'is_promo' => 'boolean',
        'is_active' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFormat($query, $format)
    {
        return $query->when($format, fn($q) => $q->where('format', $format));
    }

    public function scopeNew($query)
    {
        return $query->where('is_new', true);
    }

    public function scopePromo($query)
    {
        return $query->where('is_promo', true);
    }
}
