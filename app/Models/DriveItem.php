<?php

namespace App\Models;

use App\Enums\DriveItemType;
use App\Enums\VirusStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DriveItem extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'owner_id',
        'parent_id',
        'type',
        'target_item_id',
        'name',
        'mime_type',
        'extension',
        'size_bytes',
        'storage_disk',
        'storage_path',
        'sha256_hash',
        'icon',
        'color',
        'is_pinned',
        'pinned_at',
        'virus_status',
        'virus_scanned_at',
        'is_quarantined',
        'trashed_by_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (DriveItem $item) {
            if (empty($item->uuid)) {
                $item->uuid = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => DriveItemType::class,
            'virus_status' => VirusStatus::class,
            'size_bytes' => 'integer',
            'is_pinned' => 'boolean',
            'is_quarantined' => 'boolean',
            'pinned_at' => 'datetime',
            'virus_scanned_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(DriveItem::class, 'parent_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class, 'target_item_id')->withTrashed();
    }

    public function symlinks(): HasMany
    {
        return $this->hasMany(DriveItem::class, 'target_item_id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DriveShare::class)->whereNull('revoked_at');
    }

    public function allShares(): HasMany
    {
        return $this->hasMany(DriveShare::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DriveComment::class)->latest();
    }

    public function virusScans(): HasMany
    {
        return $this->hasMany(VirusScan::class)->latest();
    }

    public function abuseReports(): HasMany
    {
        return $this->hasMany(AbuseReport::class)->latest();
    }

    public function trashedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trashed_by_id');
    }

    public function isFolder(): bool
    {
        return $this->type === DriveItemType::Folder;
    }

    public function isFile(): bool
    {
        return $this->type === DriveItemType::File;
    }

    public function isSymlink(): bool
    {
        return $this->type === DriveItemType::Symlink;
    }

    public function isTargetMissing(): bool
    {
        if (! $this->isSymlink()) {
            return false;
        }

        $target = $this->target;

        return ! $target || $target->trashed();
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
