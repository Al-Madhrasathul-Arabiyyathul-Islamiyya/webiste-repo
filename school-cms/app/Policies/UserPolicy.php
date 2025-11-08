<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Determine if the user can view users.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage');
    }

    /**
     * Determine if the user can view a specific user.
     */
    public function view(User $user, User $model): bool
    {
        return $user->can('users.manage');
    }

    /**
     * Determine if the user can create users.
     */
    public function create(User $user): bool
    {
        return $user->can('users.manage') || $user->can('users.create');
    }

    /**
     * Determine if the user can update users.
     */
    public function update(User $user, User $model): bool
    {
        return $user->can('users.manage') || $user->can('users.edit');
    }

    /**
     * Determine if the user can delete users.
     */
    public function delete(User $user, User $model): Response|bool
    {
        // Prevent self deletion
        if ($user->is($model)) {
            return Response::deny('You cannot delete your own account.', 'SELF_DELETION_FORBIDDEN');
        }

        // Prevent deletion of super admin users
        if ($model->hasRole('super_admin')) {
            return Response::deny(
                'Super admin users cannot be deleted.', 
                'SUPER_ADMIN_DELETION_FORBIDDEN'
            );
        }

        return $user->can('users.manage') || $user->can('users.delete');
    }

    /**
     * Determine if the user can manage users (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('users.manage');
    }

    /**
     * Determine if the user can assign roles to users.
     */
    public function assignRoles(User $user, User $model): bool
    {
        return $user->can('users.manage') || $user->can('users.assign_roles');
    }
}