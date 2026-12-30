<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use Notifiable;

    protected $attributes = [
        'role' => 'user',
        'status' => 'active',
        'is_demo' => false,
        'locale' => 'pt-BR',
        'theme' => 'light',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'is_demo',
        'locale',
        'theme',
        'courtesy_storage_bytes',
        'lifetime_storage_bytes',
        'suspended_at',
        'suspended_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_demo' => 'boolean',
            'courtesy_storage_bytes' => 'integer',
            'lifetime_storage_bytes' => 'integer',
            'suspended_at' => 'datetime',
        ];
    }

    public function isSuperadmin(): bool
    {
        return $this->role === UserRole::Superadmin;
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended' || $this->suspended_at !== null;
    }

    public function isDemo(): bool
    {
        return (bool) $this->is_demo;
    }

    public function driveItems(): HasMany
    {
        return $this->hasMany(DriveItem::class, 'owner_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->latestOfMany();
    }

    public function lifetimePurchases(): HasMany
    {
        return $this->hasMany(LifetimeStoragePurchase::class);
    }

    public function ownedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'owner_id');
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members')
            ->withPivot(['role', 'added_by_id'])
            ->withTimestamps();
    }
}
