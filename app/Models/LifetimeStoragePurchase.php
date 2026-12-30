<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LifetimeStoragePurchase extends Model
{
    protected $fillable = [
        'user_id',
        'bytes_added',
        'unit_price_cents',
        'discount_percent',
        'total_price_cents',
        'currency',
        'source',
        'payment_reference',
        'granted_by_admin_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'bytes_added' => 'integer',
            'unit_price_cents' => 'integer',
            'discount_percent' => 'integer',
            'total_price_cents' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by_admin_id');
    }
}
