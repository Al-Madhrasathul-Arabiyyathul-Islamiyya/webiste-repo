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
use App\Models\Lookups\AnnouncementPriority;
use App\Models\Lookups\AnnouncementType;
use App\Models\Lookups\AudienceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use HasFactory, HasTranslations, HasMedia, HasAuthor, HasStatus, HasFeatured, HasSlug, HasMeta, HasKeywords;

    /**
     * Fields that are translatable via HasTranslations trait
     */
    protected $translatable = ['title', 'content', 'excerpt'];

    protected $fillable = [
        'slug',
        'featured',
        'sticky',
        'author_id',
        'published_at',
        'expires_at',
        'requires_acknowledgment',
        'view_count',
        'acknowledgment_count',
        'announcement_priority_id',
        'announcement_type_id',
        'content_status_id',
        'audience_type_id',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'sticky' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'requires_acknowledgment' => 'boolean',
        'view_count' => 'integer',
        'acknowledgment_count' => 'integer',
    ];

    public function announcementPriority(): BelongsTo
    {
        return $this->belongsTo(AnnouncementPriority::class);
    }

    public function announcementType(): BelongsTo
    {
        return $this->belongsTo(AnnouncementType::class);
    }

    public function audienceType(): BelongsTo
    {
        return $this->belongsTo(AudienceType::class);
    }

    public function scopeSticky($query)
    {
        return $query->where('sticky', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->whereHas('announcementType', function ($q) use ($type) {
            $q->where('name', $type);
        });
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->whereHas('announcementPriority', function ($q) use ($priority) {
            $q->where('name', $priority);
        });
    }

    public function scopeByTargetAudience($query, $audience)
    {
        return $query->whereHas('audienceType', function ($q) use ($audience) {
            $q->where('name', $audience);
        });
    }

    public function scopeActive($query)
    {
        return $query->where(function ($query) {
            $query->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
        });
    }

    public function resolveRouteBinding($value, $field = null)
    {
        // Try to find by ID first (if numeric)
        if (is_numeric($value)) {
            return $this->where('id', $value)->first();
        }
        
        // Otherwise try to find by slug
        return $this->where('slug', $value)->first();
    }
}
