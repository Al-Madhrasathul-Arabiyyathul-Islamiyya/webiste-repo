<?php

namespace App\Models;

use App\Traits\HasTranslations;
use App\Traits\HasMedia;
use App\Traits\HasAuthor;
use App\Traits\HasStatus;
use App\Traits\HasFeatured;
use App\Traits\HasSlug;
use App\Traits\HasMeta;
use App\Traits\HasKeywords;
use App\Models\Lookups\EventStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory, HasTranslations, HasMedia, HasAuthor, HasStatus, HasFeatured, HasSlug, HasMeta, HasKeywords;

    /**
     * Fields that are translatable via HasTranslations trait
     */
    protected $translatable = ['title', 'description', 'content'];

    protected $fillable = [
        'slug',
        'is_featured',
        'event_start',
        'event_end',
        'venue',
        'is_all_day',
        'published_at',
        'author_id',
        'content_status_id',
        'event_status_id',
    ];

    protected $casts = [
        'event_start' => 'datetime',
        'event_end' => 'datetime',
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_all_day' => 'boolean',
    ];

    public function eventStatus(): BelongsTo
    {
        return $this->belongsTo(EventStatus::class);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('event_start', '>', now())
                    ->orderBy('event_start', 'asc');
    }

    public function scopePast($query)
    {
        return $query->where('event_end', '<', now())
                    ->orderBy('event_start', 'desc');
    }

    public function scopeOngoing($query)
    {
        return $query->where('event_start', '<=', now())
                    ->where('event_end', '>=', now());
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('event_start', now()->month)
                    ->whereYear('event_start', now()->year);
    }


    // Accessors
    public function getDurationAttribute(): string
    {
        if ($this->is_all_day) {
            return 'All Day';
        }

        $start = $this->event_start;
        $end = $this->event_end;

        if ($start->isSameDay($end)) {
            return $start->format('M j, Y') . ' ' . $start->format('g:i A') . ' - ' . $end->format('g:i A');
        }

        return $start->format('M j, Y g:i A') . ' - ' . $end->format('M j, Y g:i A');
    }

    public function getStatusLabelAttribute(): string
    {
        $now = now();

        if ($this->event_end < $now) {
            return 'Past';
        }

        if ($this->event_start <= $now && $this->event_end >= $now) {
            return 'Ongoing';
        }

        return 'Upcoming';
    }

    public function getIsUpcomingAttribute(): bool
    {
        return $this->event_start > now();
    }

    public function getIsOngoingAttribute(): bool
    {
        $now = now();
        return $this->event_start <= $now && $this->event_end >= $now;
    }

    public function getIsPastAttribute(): bool
    {
        return $this->event_end < now();
    }
}
