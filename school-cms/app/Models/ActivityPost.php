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
use App\Models\Lookups\ActivityPostType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityPost extends Model
{
    use HasFactory, HasTranslations, HasMedia, HasAuthor, HasStatus, HasFeatured, HasSlug, HasMeta, HasKeywords;

    /**
     * Fields that are translatable via HasTranslations trait
     */
    protected $translatable = ['title', 'content', 'excerpt'];

    protected $fillable = [
        'activity_id',
        'slug',
        'featured',
        'author_id',
        'published_at',
        'event_date',
        'event_location',
        'activity_post_type_id',
        'content_status_id',
    ];

    protected $casts = [
        'activity_id' => 'integer',
        'featured' => 'boolean',
        'published_at' => 'datetime',
        'event_date' => 'datetime',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function activityPostType(): BelongsTo
    {
        return $this->belongsTo(ActivityPostType::class);
    }
}
