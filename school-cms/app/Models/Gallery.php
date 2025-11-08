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
use App\Models\Lookups\GalleryCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gallery extends Model
{
    use HasFactory, HasTranslations, HasMedia, HasAuthor, HasStatus, HasFeatured, HasSlug, HasMeta, HasKeywords;

    /**
     * Fields that are translatable via HasTranslations trait
     */
    protected $translatable = ['title', 'description'];

    protected $fillable = [
        'slug',
        'featured',
        'author_id',
        'published_at',
        'event_date',
        'location',
        'photographer',
        'total_photos',
        'view_count',
        'download_count',
        'gallery_category_id',
        'content_status_id',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'published_at' => 'datetime',
        'event_date' => 'datetime',
        'total_photos' => 'integer',
        'view_count' => 'integer',
        'download_count' => 'integer',
    ];

    public function galleryCategory(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class);
    }

    public function getImageCountAttribute(): int
    {
        return $this->media->count();
    }
}
