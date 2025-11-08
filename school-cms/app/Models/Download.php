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
use App\Models\Lookups\DownloadCategory;
use App\Models\Lookups\DownloadFileType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Download extends Model
{
    use HasFactory, HasTranslations, HasMedia, HasAuthor, HasStatus, HasFeatured, HasSlug, HasMeta, HasKeywords;

    /**
     * Fields that are translatable via HasTranslations trait
     */
    protected $translatable = ['title', 'description'];

    protected $fillable = [
        'slug',
        'file_size',
        'file_url',
        'requires_login',
        'featured',
        'author_id',
        'published_at',
        'download_count',
        'version',
        'expiry_date',
        'download_category_id',
        'download_file_type_id',
        'content_status_id',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'requires_login' => 'boolean',
        'featured' => 'boolean',
        'published_at' => 'datetime',
        'download_count' => 'integer',
        'expiry_date' => 'datetime',
    ];

    public function downloadCategory(): BelongsTo
    {
        return $this->belongsTo(DownloadCategory::class);
    }

    public function downloadFileType(): BelongsTo
    {
        return $this->belongsTo(DownloadFileType::class);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->whereHas('downloadCategory', function ($q) use ($category) {
            $q->where('name', $category);
        });
    }

    public function incrementDownloadCount()
    {
        $this->increment('download_count');
    }
}
