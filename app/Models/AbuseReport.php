<?php

namespace App\Models;

use App\Enums\AbuseCategory;
use App\Enums\AbuseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbuseReport extends Model
{
    protected $fillable = [
        'drive_item_id',
        'share_token',
        'reporter_user_id',
        'reporter_name',
        'reporter_email',
        'category',
        'description',
        'evidence_url',
        'status',
        'resolved_by_id',
        'resolution_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => AbuseCategory::class,
            'status' => AbuseStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function driveItem(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class)->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }
}
