<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Announcement;

class AnnouncementPolicy
{
    /**
     * Determine if the user can view announcements.
     */
    public function viewAny(User $user): bool
    {
        return true; // Announcements are generally viewable by all authenticated users
    }

    /**
     * Determine if the user can view a specific announcement.
     */
    public function view(User $user, Announcement $announcement): bool
    {
        return true; // Individual announcements are viewable by all authenticated users
    }

    /**
     * Determine if the user can create announcements.
     */
    public function create(User $user): bool
    {
        return $user->can('announcements.create') || 
               $user->can('announcements.manage');
    }

    /**
     * Determine if the user can update announcements.
     */
    public function update(User $user, Announcement $announcement): bool
    {
        // Author can always edit their own announcement
        if ($announcement->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        return $user->can('announcements.edit') || 
               $user->can('announcements.manage');
    }

    /**
     * Determine if the user can delete announcements.
     */
    public function delete(User $user, Announcement $announcement): bool
    {
        // Author can always delete their own announcement
        if ($announcement->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        return $user->can('announcements.manage');
    }

    /**
     * Determine if the user can manage announcements (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('announcements.manage');
    }

    /**
     * Determine if the user can publish announcements.
     */
    public function publish(User $user, Announcement $announcement): bool
    {
        // Author can publish their own announcement
        if ($announcement->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        return $user->can('announcements.publish') || 
               $user->can('announcements.manage');
    }
}