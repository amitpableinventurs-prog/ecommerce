<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_VENDOR = 'vendor';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'company_name',
        'slug', 'address', 'logo', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isVendor(): bool
    {
        return $this->role === self::ROLE_VENDOR;
    }

    public function displayName(): string
    {
        return $this->company_name ?: $this->name;
    }

    public function isHiddenOnStorefront(): bool
    {
        return in_array(strtolower((string) $this->email), array_map('strtolower', config('shop.hidden_vendors', [])), true);
    }

    /** Seller name shown to customers: the shop's own name for hidden vendors. */
    public function storefrontName(): string
    {
        return $this->isHiddenOnStorefront() ? config('shop.name') : $this->displayName();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'vendor_id');
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class, 'vendor_id');
    }

    public function scopeVendors(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_VENDOR);
    }

    /** Active vendors that may be shown on the storefront. */
    public function scopeListed(Builder $query): Builder
    {
        return $query->vendors()->active()->whereNotIn('email', config('shop.hidden_vendors', []));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
