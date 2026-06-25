<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/**
 * Модель Заказа
 *
 * Основная бизнес-сущность приложения.
 * Поддерживает два типа обслуживания: на месте в кафе и takeaway (с собой).
 *
 * Жизненный цикл статуса:
 * pending → accepted → preparing → ready → completed
 * В любой момент можно отменить (cancelled).
 */
class Order extends Model
{
    use SoftDeletes;
    //константы статусов заказа
    const STATUS_PENDING = 'pending';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_PREPARING = 'preparing';
    const STATUS_READY = 'ready';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    //константы статусов оплаты
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_REFUNDED = 'refunded';

    protected $fillable = [
        'user_id',
        'order_number',
        'type',
        'cafe_id',
        'delivery_address',
        'contact_name',      // ← добавлено
        'contact_phone',
        'contact_email',     // ← добавлено
        'total_amount',
        'status',
        'payment_method',
        'payment_status',
        'scheduled_at',
        'comment'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'scheduled_at' => 'datetime',
    ];

    /**
     * Генерирует уникальный читаемый номер заказа
     */
    public static function generateOrderNumber(): string
    {
        return 'SB-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }

    /**
     * Позиции товаров в заказе
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
    /**
     * Пользователь, оформивший заказ
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Кафе, в котором будет выдан заказ
     */
    public function cafe(): BelongsTo
    {
        return $this->belongsTo(Cafe::class);
    }
    /**
     * Получить читаемое название статуса заказа
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            self::STATUS_PENDING   => 'Ожидает подтверждения',
            self::STATUS_ACCEPTED  => 'Принят',
            self::STATUS_PREPARING => 'Готовится',
            self::STATUS_READY     => 'Готов к выдаче',
            self::STATUS_COMPLETED => 'Завершён',
            self::STATUS_CANCELLED => 'Отменён',
            default                => 'Неизвестно',
        };
    }
    /**
     * Получить читаемое название статуса оплаты
     */
    public function getPaymentStatusLabel(): string
    {
        return match($this->payment_status) {
            self::PAYMENT_PENDING  => 'Ожидает оплаты',
            self::PAYMENT_PAID     => 'Оплачен',
            self::PAYMENT_REFUNDED => 'Возврат',
            default                => 'Неизвестно',
        };
    }
    /**
     * Проверяет, возможен ли переход в новый статус
     */
    public function canChangeStatus(string $newStatus): bool
    {
        $allowedTransitions = [
            self::STATUS_PENDING   => [self::STATUS_ACCEPTED, self::STATUS_CANCELLED],
            self::STATUS_ACCEPTED  => [self::STATUS_PREPARING, self::STATUS_CANCELLED],
            self::STATUS_PREPARING => [self::STATUS_READY, self::STATUS_CANCELLED],
            self::STATUS_READY     => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_COMPLETED => [],
            self::STATUS_CANCELLED => [],
        ];

        return in_array($newStatus, $allowedTransitions[$this->status] ?? []);
    }
}
