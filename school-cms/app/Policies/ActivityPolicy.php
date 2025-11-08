<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Activity;
use App\Models\ActivityPost;
use App\Services\UniversalPermissionService;

class ActivityPolicy
{
    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}

    /**
     * Determine if the user can view activities.
     */
    public function viewAny(User $user): bool
    {
        return true; // Activities are generally viewable by all authenticated users
    }

    /**
     * Determine if the user can view a specific activity.
     */
    public function view(User $user, Activity $activity): bool
    {
        return true; // Individual activities are viewable by all authenticated users
    }

    /**
     * Determine if the user can create activities.
     */
    public function create(User $user): bool
    {
        return $user->can('activities.create') || 
               $user->can('activities.manage');
    }

    /**
     * Determine if the user can update activities.
     */
    public function update(User $user, Activity $activity): bool
    {
        // Author can always edit their own activity
        if ($activity->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        if ($user->can('activities.edit') || $user->can('activities.manage')) {
            return true;
        }

        // Check resource-specific permissions
        return $this->permissionService->userHasResourcePermission(
            $user, 
            'activity', 
            $activity->id, 
            'edit'
        );
    }

    /**
     * Determine if the user can delete activities.
     */
    public function delete(User $user, Activity $activity): bool
    {
        // Author can always delete their own activity
        if ($activity->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        if ($user->can('activities.manage')) {
            return true;
        }

        // Check resource-specific permissions
        return $this->permissionService->userHasResourcePermission(
            $user, 
            'activity', 
            $activity->id, 
            'delete'
        );
    }

    /**
     * Determine if the user can manage activities (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('activities.manage');
    }

    /**
     * Determine if the user can publish activities.
     */
    public function publish(User $user, Activity $activity): bool
    {
        // Author can publish their own activity
        if ($activity->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        if ($user->can('activities.publish') || $user->can('activities.manage')) {
            return true;
        }

        // Check resource-specific permissions
        return $this->permissionService->userHasResourcePermission(
            $user, 
            'activity', 
            $activity->id, 
            'publish'
        );
    }

    /**
     * Determine if the user can manage a specific activity (complex permissions).
     * This handles the two-level hierarchy: System Admins + Activity-specific roles
     */
    public function manageActivity(User $user, Activity $activity): bool
    {
        // System-level admins can manage all activities
        if ($user->can('activities.manage') || $user->can('activities.edit')) {
            return true;
        }

        // Activity author can manage their own activity
        if ($activity->author_id === $user->id) {
            return true;
        }

        // Check activity-specific permissions through UniversalPermissionService
        return $this->permissionService->userHasResourcePermission(
            $user,
            'activity',
            $activity->id,
            'manage'
        );
    }

    /**
     * Determine if the user can create posts for a specific activity.
     */
    public function createPost(User $user, Activity $activity): bool
    {
        // System-level permissions
        if ($user->can('activities.manage')) {
            return true;
        }

        // Activity-specific permissions (e.g., media_club.author, scouts.author)
        return $this->permissionService->userHasResourcePermission(
            $user,
            'activity',
            $activity->id,
            'create'
        );
    }

    /**
     * Determine if the user can edit activity posts.
     */
    public function editPost(User $user, Activity $activity, ActivityPost $post): bool
    {
        // System-level permissions
        if ($user->can('activities.manage')) {
            return true;
        }

        // Post author can edit their own post
        if ($post->author_id === $user->id) {
            return true;
        }

        // Activity-specific permissions (e.g., media_club.editor, scouts.manager)
        return $this->permissionService->userHasResourcePermission(
            $user,
            'activity',
            $activity->id,
            'edit'
        ) || $this->permissionService->userHasResourcePermission(
            $user,
            'activity',
            $activity->id,
            'manage'
        );
    }

    /**
     * Determine if the user can delete activity posts.
     */
    public function deletePost(User $user, Activity $activity, ActivityPost $post): bool
    {
        // System-level permissions
        if ($user->can('activities.manage')) {
            return true;
        }

        // Post author can delete their own post
        if ($post->author_id === $user->id) {
            return true;
        }

        // Activity-specific permissions (manager level required for deletion)
        return $this->permissionService->userHasResourcePermission(
            $user,
            'activity',
            $activity->id,
            'manage'
        );
    }

    /**
     * Determine if the user can manage moderators for activities.
     * This is for assigning users to activity-specific roles.
     */
    public function manageModerators(User $user): bool
    {
        return $user->can('activities.manage_moderators') || 
               $user->can('activities.manage');
    }
}