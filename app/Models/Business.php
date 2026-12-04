<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    protected $fillable = [
        'name', 'city', 'category', 'address', 'phone', 'hours',
        'website', 'email', 'description', 'services',
        'google_business_text', 'google_business_url',
    ];

    protected $casts = [
        'services' => 'array',
    ];

    public function sourceMaterials(): HasMany
    {
        return $this->hasMany(SourceMaterial::class);
    }

    public function generatedSites(): HasMany
    {
        return $this->hasMany(GeneratedSite::class);
    }

    public function latestSite(): ?GeneratedSite
    {
        return $this->generatedSites()->latest()->first();
    }
}
