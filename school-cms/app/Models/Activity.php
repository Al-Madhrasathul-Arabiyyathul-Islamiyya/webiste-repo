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
use App\Models\Lookups\ActivityType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    use HasFactory, HasTranslations, HasMedia, HasAuthor, HasStatus, HasFeatured, HasSlug, HasMeta, HasKeywords;

    /**
     * Fields that are translatable via HasTranslations trait
     */
    protected $translatable = ['title', 'description', 'content'];

    protected $fillable = [
        'slug',
        'featured',
        'established_date',
        'meeting_schedule',
        'contact_email',
        'contact_phone',
        'author_id',
        'activity_type_id',
        'content_status_id',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'established_date' => 'date',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(ActivityPost::class);
    }

    public function moderators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'activity_moderators', 'activity_id', 'user_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function activityType(): BelongsTo
    {
        return $this->belongsTo(ActivityType::class);
    }

    public function scopeClubs($query)
    {
        return $query->whereHas('activityType', function ($q) {
            $q->where('name', 'club');
        });
    }

    public function scopeUniformBodies($query)
    {
        return $query->whereHas('activityType', function ($q) {
            $q->where('name', 'uniform_body');
        });
    }
}
