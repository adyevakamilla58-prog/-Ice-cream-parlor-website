<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
/**
 * Модель Пользователя
 *
 * Поддерживает обычную регистрацию и авторизацию через Google (OAuth).
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    //роли пользователей
    const ROLE_CUSTOMER = 'customer';
    const ROLE_CHEF = 'chef';
    const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'phone',
        'address',
        'role',
        'is_active',
        'email_verified',
        'provider',
        'provider_id',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active'         => 'boolean',
            'email_verified'    => 'boolean',
            'password'          => 'hashed',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
    /**
     * Пользователь авторизовался через OAuth (Google)
     */
    public function isOAuthUser(): bool
    {
        return !is_null($this->provider);
    }

    /**
     * Является ли сотрудником кафе
     */
    public function isStaff(): bool
    {
        return in_array($this->role, [self::ROLE_CHEF, self::ROLE_ADMIN]);
    }

    /**
     * Является ли администратором
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
