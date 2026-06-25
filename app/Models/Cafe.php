<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/**
 * Модель Кафе
 *
 * Точки выдачи заказов. Каждое кафе имеет своё расположение и график работы.
 */
class Cafe extends Model
{
    protected $fillable = [
        'name',
        'address',
        'lat',
        'lng',
        'opens_at',
        'closes_at',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'lat'       => 'decimal:8',
        'lng'       => 'decimal:8',
    ];
    /**
     * Заказы, оформленные для этого кафе
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
    /**
     * Scope: только активные кафе
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
