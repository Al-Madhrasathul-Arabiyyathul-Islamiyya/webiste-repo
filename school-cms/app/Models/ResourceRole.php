<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class ResourceRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'resource_type',
        'resource_id',
        'resource_identifier', 
        'role_type',
        'permissions',
        'assigned_at',
        'assigned_by',
        'expires_at',
    ];

    protected $casts = [
        'permissions' => 'array',
        'assigned_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * User who has this resource role
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * User who assigned this role
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Get the resource this role applies to (polymorphic)
     */
    public function resource()
    {
        return $this->morphTo('resource', 'resource_type', 'resource_id');
    }

    /**
     * Scope to filter by resource type
     */
    public function scopeForResourceType($query, string $resourceType)
    {
        return $query->where('resource_type', $resourceType);
    }

    /**
     * Scope to filter by specific resource
     */
    public function scopeForResource($query, string $resourceType, int|string $resourceId)
    {
        $query->where('resource_type', $resourceType);
        
        if (is_numeric($resourceId)) {
            $query->where('resource_id', $resourceId);
        } else {
            $query->where('resource_identifier', $resourceId);
        }
        
        return $query;
    }

    /**
     * Scope to filter active (non-expired) roles
     */
    public function scopeActive($query)
    {
        return $query->where(function ($query) {
            $query->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope to filter expired roles
     */
    public function scopeExpired($query)
    {
        return $query->whereNotNull('expires_at')
                    ->where('expires_at', '<=', now());
    }

    /**
     * Check if role is expired
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if role is active
     */
    public function isActive(): bool
    {
        return !$this->isExpired();
    }

    /**
     * Get resource identifier (ID or slug)
     */
    public function getResourceIdentifierAttribute(): int|string
    {
        // Return resource_id first (for numeric IDs), then resource_identifier (for slugs)
        return $this->resource_id ?: ($this->attributes['resource_identifier'] ?? $this->resource_id);
    }

    /**
     * Get additional permissions beyond the role type
     */
    public function getAdditionalPermissions(): array
    {
        return $this->permissions ?? [];
    }

    /**
     * Check if this role has a specific additional permission
     */
    public function hasAdditionalPermission(string $permission): bool
    {
        return in_array($permission, $this->getAdditionalPermissions());
    }

    /**
     * Get formatted role description
     */
    public function getDescriptionAttribute(): string
    {
        $resourceName = $this->getResourceName();
        return "{$this->role_type} of {$resourceName}";
    }

    /**
     * Get human-readable resource name
     */
    private function getResourceName(): string
    {
        $identifier = $this->getResourceIdentifierAttribute();
        
        return match($this->resource_type) {
            'activity' => "Activity #{$identifier}",
            'page' => "Page: {$identifier}",
            'category' => "Category: {$identifier}", 
            'department' => "Department: {$identifier}",
            default => "{$this->resource_type}: {$identifier}"
        };
    }

    /**
     * Extend the role expiration
     */
    public function extend(Carbon $newExpiryDate): bool
    {
        return $this->update(['expires_at' => $newExpiryDate]);
    }

    /**
     * Make role permanent (remove expiration)
     */
    public function makePermanent(): bool
    {
        return $this->update(['expires_at' => null]);
    }
}