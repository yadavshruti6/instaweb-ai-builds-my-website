<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourceMaterial extends Model
{
    protected $fillable = [
        'business_id', 'kind', 'label', 'url', 'file_path',
        'raw_text', 'fetch_status', 'fetch_note', 'fetched_at',
    ];

    protected $casts = [
        'fetched_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
