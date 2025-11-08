<?php

namespace App\Traits;

use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasStatus
{
    public function status(): BelongsTo
    {
        return $this->belongsTo(ContentStatus::class, 'content_status_id');
    }

    public function scopePublished($query)
    {
        return $query->whereHas('status', function ($q) {
            $q->where('name', 'published');
        });
    }

    public function scopeDraft($query)
    {
        return $query->whereHas('status', function ($q) {
            $q->where('name', 'draft');
        });
    }

    public function scopeArchived($query)
    {
        return $query->whereHas('status', function ($q) {
            $q->where('name', 'archived');
        });
    }
}
