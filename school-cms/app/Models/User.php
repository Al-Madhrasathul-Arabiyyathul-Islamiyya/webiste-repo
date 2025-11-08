<?php

namespace App\Models;

use App\Traits\HasMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles, HasMedia;

    protected $fillable = [
        'email',
        'password',
        'name',
        'designation',
        'phone',
        'avatar',
        'google_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'name' => 'array',
        'designation' => 'array',
        'is_active' => 'boolean',
    ];

    // Override name attribute to return string for Filament compatibility
    public function getNameAttribute()
    {
        // If accessing raw data, return the array
        if (isset($this->attributes['name']) && is_string($this->attributes['name'])) {
            $nameData = json_decode($this->attributes['name'], true);
            if (is_array($nameData)) {
                $locale = app()->getLocale();
                return $nameData[$locale] ?? $nameData['dv'] ?? $nameData[array_key_first($nameData)] ?? $this->email;
            }
        }
        
        // Fallback to email if no name data
        return $this->email;
    }

    // Override designation attribute to return string based on locale
    public function getDesignationAttribute()
    {
        // If accessing raw data from database
        if (isset($this->attributes['designation']) && is_string($this->attributes['designation'])) {
            $designationData = json_decode($this->attributes['designation'], true);
            if (is_array($designationData)) {
                $locale = app()->getLocale();
                return $designationData[$locale] ?? $designationData['dv'] ?? $designationData[array_key_first($designationData)] ?? null;
            }
        }
        
        // If no designation data
        return null;
    }

    // Set name data (for seeding and updates)
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = is_array($value) ? json_encode($value) : $value;
    }

    // Set designation data (for seeding and updates)
    public function setDesignationAttribute($value)
    {
        $this->attributes['designation'] = is_array($value) ? json_encode($value) : $value;
    }

    // Multilingual name getter
    public function getMultilingualName(): ?array
    {
        if (isset($this->attributes['name']) && is_string($this->attributes['name'])) {
            return json_decode($this->attributes['name'], true);
        }
        return null;
    }

    // Get name in specific locale
    public function getNameInLocale(string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        $nameData = $this->getMultilingualName();
        if (is_array($nameData)) {
            return $nameData[$locale] ?? $nameData['dv'] ?? $nameData[array_key_first($nameData)] ?? null;
        }
        return null;
    }

    public function getDesignationInLocale(string $locale = null): ?string
    {
        // Get raw designation data as array
        $designationData = null;
        if (isset($this->attributes['designation']) && is_string($this->attributes['designation'])) {
            $designationData = json_decode($this->attributes['designation'], true);
        }
        
        if (!is_array($designationData)) {
            return null;
        }
        
        $locale = $locale ?? app()->getLocale();
        return $designationData[$locale] ?? $designationData['dv'] ?? $designationData[array_key_first($designationData)] ?? null;
    }

    // Backward compatibility method
    public function getDesignation(string $locale = null): ?string
    {
        return $this->getDesignationInLocale($locale);
    }

    // Relationships
    public function news()
    {
        return $this->hasMany(News::class, 'author_id');
    }

    public function events()
    {
        return $this->hasMany(Event::class, 'author_id');
    }

    public function moderatedActivities()
    {
        return $this->belongsToMany(Activity::class, 'activity_moderators', 'user_id', 'activity_id');
    }

    /**
     * Resource-specific role assignments
     */
    public function resourceRoles()
    {
        return $this->hasMany(ResourceRole::class);
    }

    /**
     * Get active resource roles
     */
    public function activeResourceRoles()
    {
        return $this->resourceRoles()->active();
    }

    /**
     * Check if user has any resource roles
     */
    public function hasResourceRoles(): bool
    {
        return $this->resourceRoles()->active()->exists();
    }

    /**
     * Get resource roles for specific resource type
     */
    public function getResourceRolesForType(string $resourceType)
    {
        return $this->resourceRoles()
            ->active()
            ->forResourceType($resourceType)
            ->get();
    }

    /**
     * Check if user has specific resource role
     */
    public function hasResourceRole(string $resourceType, int|string $resourceId, ?string $roleType = null): bool
    {
        $query = $this->resourceRoles()
            ->active()
            ->forResource($resourceType, $resourceId);
            
        if ($roleType) {
            $query->where('role_type', $roleType);
        }
        
        return $query->exists();
    }

    /**
     * Get user's role for specific resource
     */
    public function getResourceRole(string $resourceType, int|string $resourceId): ?ResourceRole
    {
        return $this->resourceRoles()
            ->active()
            ->forResource($resourceType, $resourceId)
            ->first();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Accessors for Filament
    public function getLocalizedNameAttribute(): string
    {
        return $this->getName() ?? $this->email;
    }

    public function getLocalizedDesignationAttribute(): ?string
    {
        return $this->getDesignationInLocale();
    }

    /**
     * Get the user's avatar URL
     * First checks for media system avatar, then falls back to simple avatar field
     */
    public function getAvatarUrlAttribute(): ?string
    {
        // Check for media system avatar first
        $avatarMedia = $this->getFirstMedia('avatar');
        if ($avatarMedia) {
            return $avatarMedia->getUrl();
        }
        
        // Fall back to simple avatar field for backward compatibility
        if ($this->avatar) {
            // If it's already a full URL, return as is
            if (str_starts_with($this->avatar, 'http')) {
                return $this->avatar;
            }
            
            // If it's a storage path, convert to full URL
            if (str_starts_with($this->avatar, 'storage/')) {
                return asset($this->avatar);
            }
            
            // Otherwise assume it's a relative path in storage
            return Storage::disk('public')->url($this->avatar);
        }
        
        return null;
    }

    /**
     * Get avatar with fallback to default
     */
    public function getAvatarUrl($default = null): ?string
    {
        return $this->getAvatarUrlAttribute() ?: $default;
    }
}