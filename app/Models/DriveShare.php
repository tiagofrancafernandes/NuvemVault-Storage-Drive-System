<?php

namespace App\Models;

use App\Enums\SharePermission;
use App\Enums\ShareType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DriveShare extends Model
{
    protected $fillable = [
        'drive_item_id',
        'share_type',
        'grantee_user_id',
        'grantee_email',
        'team_id',
        'permission',
        'token',
        'expires_at',
        'password_hash',
        'created_by_id',
        'revoked_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected static function booted(): void
    {
        static::creating(function (DriveShare $share) {
            if ($share->share_type === ShareType::PublicLink && empty($share->token)) {
                $share->token = Str::random(40);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'share_type' => ShareType::class,
            'permission' => SharePermission::class,
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function driveItem(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class);
    }

    public function granteeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grantee_user_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }
}
