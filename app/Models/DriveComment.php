<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriveComment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'drive_item_id',
        'user_id',
        'guest_name',
        'guest_email',
        'body',
    ];

    public function driveItem(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
