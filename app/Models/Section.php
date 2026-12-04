<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Section extends Model
{
    protected $fillable = [
        'generated_site_id', 'key', 'title', 'body',
        'source_refs', 'verified', 'sort_order',
    ];

    protected $casts = [
        'source_refs' => 'array',
        'verified' => 'boolean',
    ];

    public function generatedSite(): BelongsTo
    {
        return $this->belongsTo(GeneratedSite::class);
    }
}
