<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Gallery;

class GalleryPolicy
{
    /**
     * Determine if the user can view galleries.
     */
    public function viewAny(User $user): bool
    {
        return true; // Galleries are generally viewable by all authenticated users
    }

    /**
     * Determine if the user can view a specific gallery.
     */
    public function view(User $user, Gallery $gallery): bool
    {
        return true; // Individual galleries are viewable by all authenticated users
    }

    /**
     * Determine if the user can create galleries.
     */
    public function create(User $user): bool
    {
        return $user->can('galleries.create') || 
               $user->can('galleries.manage');
    }

    /**
     * Determine if the user can update galleries.
     */
    public function update(User $user, Gallery $gallery): bool
    {
        // Author can always edit their own gallery
        if ($gallery->author_id === $user->id) {
            return true;
        }

        return $user->can('galleries.edit') || 
               $user->can('galleries.manage');
    }

    /**
     * Determine if the user can delete galleries.
     */
    public function delete(User $user, Gallery $gallery): bool
    {
        // Author can always delete their own gallery
        if ($gallery->author_id === $user->id) {
            return true;
        }

        return $user->can('galleries.delete') || 
               $user->can('galleries.manage');
    }

    /**
     * Determine if the user can manage galleries (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('galleries.manage');
    }

    /**
     * Determine if the user can publish galleries.
     */
    public function publish(User $user, Gallery $gallery): bool
    {
        // Author can publish their own gallery
        if ($gallery->author_id === $user->id) {
            return true;
        }

        return $user->can('galleries.publish') || 
               $user->can('galleries.manage');
    }
}