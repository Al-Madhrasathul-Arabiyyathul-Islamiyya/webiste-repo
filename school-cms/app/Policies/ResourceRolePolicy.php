<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ResourceRole;

class ResourceRolePolicy
{
    /**
     * Determine if the user can view resource roles.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage') || 
               $user->can('roles.manage');
    }

    /**
     * Determine if the user can view a specific resource role.
     */
    public function view(User $user, ResourceRole $resourceRole): bool
    {
        return $user->can('users.manage') || 
               $user->can('roles.manage');
    }

    /**
     * Determine if the user can assign resource roles.
     */
    public function create(User $user): bool
    {
        return $user->can('users.manage') || 
               $user->can('users.assign_roles') || 
               $user->can('roles.manage');
    }

    /**
     * Determine if the user can update resource roles.
     */
    public function update(User $user, ResourceRole $resourceRole): bool
    {
        return $user->can('users.manage') || 
               $user->can('users.assign_roles') || 
               $user->can('roles.manage');
    }

    /**
     * Determine if the user can remove resource roles.
     */
    public function delete(User $user, ResourceRole $resourceRole): bool
    {
        return $user->can('users.manage') || 
               $user->can('users.assign_roles') || 
               $user->can('roles.manage');
    }

    /**
     * Determine if the user can manage resource roles for a specific resource type.
     */
    public function manageResourceType(User $user, array $context = []): bool
    {
        $resourceType = $context['resource_type'] ?? null;
        
        if (!$resourceType) {
            return false;
        }
        
        return match($resourceType) {
            'activity' => $user->can('activities.manage_moderators') || $user->can('users.manage'),
            'page' => $user->can('pages.manage') || $user->can('users.manage'),
            'category' => $user->can('categories.manage') || $user->can('users.manage'), 
            'department' => $user->can('departments.manage') || $user->can('users.manage'),
            default => $user->can('users.manage')
        };
    }
}