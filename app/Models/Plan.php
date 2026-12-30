<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name_pt',
        'name_en',
        'description_pt',
        'description_en',
        'storage_bytes',
        'monthly_price_cents',
        'currency',
        'max_teams',
        'max_team_members',
        'features_pt',
        'features_en',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'storage_bytes' => 'integer',
            'monthly_price_cents' => 'integer',
            'max_teams' => 'integer',
            'max_team_members' => 'integer',
            'features_pt' => 'array',
            'features_en' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function localizedName(string $locale): string
    {
        return $locale === 'pt-BR' ? $this->name_pt : $this->name_en;
    }

    public function localizedDescription(string $locale): ?string
    {
        return $locale === 'pt-BR' ? $this->description_pt : $this->description_en;
    }

    public function localizedFeatures(string $locale): array
    {
        return ($locale === 'pt-BR' ? $this->features_pt : $this->features_en) ?? [];
    }
}
