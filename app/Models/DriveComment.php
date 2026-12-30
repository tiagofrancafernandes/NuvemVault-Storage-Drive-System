<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriveComment extends Model
{
    use SoftDeletes;

    protected $attributes = [
        'is_hidden' => false,
    ];

    protected $fillable = [
        'drive_item_id',
        'user_id',
        'guest_name',
        'guest_email',
        'body',
        'edited_at',
        'is_hidden',
        'hidden_by_id',
        'hidden_at',
    ];

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
            'is_hidden' => 'boolean',
            'hidden_at' => 'datetime',
        ];
    }

    public function driveItem(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by_id');
    }
}
