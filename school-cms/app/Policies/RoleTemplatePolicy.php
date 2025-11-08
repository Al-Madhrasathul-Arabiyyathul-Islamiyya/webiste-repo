<?php

namespace App\Policies;

use App\Models\User;
use App\Models\RoleTemplate;

class RoleTemplatePolicy
{
    /**
     * Determine if the user can view role templates.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('roles.manage');
    }

    /**
     * Determine if the user can view a specific role template.
     */
    public function view(User $user, RoleTemplate $roleTemplate): bool
    {
        return $user->can('roles.manage');
    }

    /**
     * Determine if the user can create role templates.
     */
    public function create(User $user): bool
    {
        return $user->can('roles.manage') || $user->can('roles.create');
    }

    /**
     * Determine if the user can update role templates.
     */
    public function update(User $user, RoleTemplate $roleTemplate): bool
    {
        return $user->can('roles.manage') || $user->can('roles.edit');
    }

    /**
     * Determine if the user can delete role templates.
     */
    public function delete(User $user, RoleTemplate $roleTemplate): bool
    {
        return $user->can('roles.manage') || $user->can('roles.delete');
    }

    /**
     * Determine if the user can manage role templates (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('roles.manage');
    }

    /**
     * Determine if the user can duplicate role templates.
     */
    public function duplicate(User $user, RoleTemplate $roleTemplate): bool
    {
        return $user->can('roles.manage') || $user->can('roles.create');
    }
}