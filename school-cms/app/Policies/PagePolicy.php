<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Page;
use App\Services\UniversalPermissionService;

class PagePolicy
{
    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}

    /**
     * Determine if the user can view pages.
     */
    public function viewAny(User $user): bool
    {
        return true; // Pages are generally viewable by all authenticated users
    }

    /**
     * Determine if the user can view a specific page.
     */
    public function view(User $user, Page $page): bool
    {
        return true; // Individual pages are viewable by all authenticated users
    }

    /**
     * Determine if the user can create pages.
     */
    public function create(User $user): bool
    {
        return $user->can('pages.create') || 
               $user->can('pages.manage');
    }

    /**
     * Determine if the user can update pages.
     */
    public function update(User $user, Page $page): bool
    {
        // Author can always edit their own page
        if ($page->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        if ($user->can('pages.edit') || $user->can('pages.manage')) {
            return true;
        }

        // Check resource-specific permissions
        return $this->permissionService->userHasResourcePermission(
            $user, 
            'page', 
            $page->slug, 
            'edit'
        );
    }

    /**
     * Determine if the user can delete pages.
     */
    public function delete(User $user, Page $page): bool
    {
        // Author can always delete their own page
        if ($page->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        if ($user->can('pages.manage')) {
            return true;
        }

        // Check resource-specific permissions
        return $this->permissionService->userHasResourcePermission(
            $user, 
            'page', 
            $page->slug, 
            'delete'
        );
    }

    /**
     * Determine if the user can manage pages (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('pages.manage');
    }

    /**
     * Determine if the user can publish pages.
     */
    public function publish(User $user, Page $page): bool
    {
        // Author can publish their own page
        if ($page->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        if ($user->can('pages.publish') || $user->can('pages.manage')) {
            return true;
        }

        // Check resource-specific permissions
        return $this->permissionService->userHasResourcePermission(
            $user, 
            'page', 
            $page->slug, 
            'publish'
        );
    }
}