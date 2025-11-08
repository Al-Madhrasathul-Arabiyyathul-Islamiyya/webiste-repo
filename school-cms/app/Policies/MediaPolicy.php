<?php

namespace App\Policies;

use App\Models\User;

class MediaPolicy
{
    /**
     * Determine if the user can view media.
     */
    public function viewAny(User $user): bool
    {
        return true; // Media is generally viewable by all authenticated users
    }

    /**
     * Determine if the user can view a specific media item.
     */
    public function view(User $user, $media): bool
    {
        return true; // Individual media items are viewable by all authenticated users
    }

    /**
     * Determine if the user can upload media.
     */
    public function create(User $user): bool
    {
        return $user->can('media.upload') || 
               $user->can('media.manage');
    }

    /**
     * Determine if the user can update media.
     */
    public function update(User $user, $media = null): bool
    {
        return $user->can('media.edit') || 
               $user->can('media.manage');
    }

    /**
     * Determine if the user can delete media.
     */
    public function delete(User $user, $media = null): bool
    {
        return $user->can('media.delete') || 
               $user->can('media.manage');
    }

    /**
     * Determine if the user can manage media (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('media.manage');
    }
}