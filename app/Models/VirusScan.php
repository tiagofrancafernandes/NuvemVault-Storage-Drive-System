<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VirusScan extends Model
{
    protected $fillable = [
        'drive_item_id',
        'requested_by_id',
        'scope',
        'engine',
        'status',
        'files_scanned',
        'threats_found',
        'signature',
        'raw_output',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'files_scanned' => 'integer',
            'threats_found' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function driveItem(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class)->withTrashed();
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }
}
