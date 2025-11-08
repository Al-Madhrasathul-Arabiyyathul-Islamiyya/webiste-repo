<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Download;
use App\Services\UniversalPermissionService;

class DownloadPolicy
{
    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}

    /**
     * Determine if the user can view downloads.
     */
    public function viewAny(User $user): bool
    {
        return true; // Downloads are generally viewable by all authenticated users
    }

    /**
     * Determine if the user can view a specific download.
     */
    public function view(User $user, Download $download): bool
    {
        return true; // Individual downloads are viewable by all authenticated users
    }

    /**
     * Determine if the user can create downloads.
     */
    public function create(User $user): bool
    {
        return $user->can('downloads.create') || 
               $user->can('downloads.manage') ||
               $this->permissionService->userHasResourcePermission($user, 'department', $user->department ?? 'general', 'create');
    }

    /**
     * Determine if the user can update downloads.
     */
    public function update(User $user, Download $download): bool
    {
        // Author can always edit their own download
        if ($download->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        if ($user->can('downloads.edit') || $user->can('downloads.manage')) {
            return true;
        }

        // Check department-specific permissions
        return $this->permissionService->userHasResourcePermission(
            $user, 
            'department', 
            $download->category ?? 'general', 
            'edit'
        );
    }

    /**
     * Determine if the user can delete downloads.
     */
    public function delete(User $user, Download $download): bool
    {
        // Author can always delete their own download
        if ($download->author_id === $user->id) {
            return true;
        }

        // Check system-level permissions
        if ($user->can('downloads.manage')) {
            return true;
        }

        // Check department-specific permissions
        return $this->permissionService->userHasResourcePermission(
            $user, 
            'department', 
            $download->category ?? 'general', 
            'delete'
        );
    }

    /**
     * Determine if the user can manage downloads (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('downloads.manage');
    }

    /**
     * Determine if the user can create downloads in a specific category.
     * This handles department isolation (HR, Academic, Administration)
     */
    public function createInCategory(User $user, string $category): bool
    {
        // System-level permissions
        if ($user->can('downloads.create') || $user->can('downloads.manage')) {
            return true;
        }

        // Category-specific permissions (e.g., downloads.hr.manage, downloads.academic.manage)
        return $user->can("downloads.{$category}.manage") || 
               $user->can("downloads.{$category}.create");
    }

    /**
     * Determine if the user can edit downloads in a specific category.
     */
    public function editInCategory(User $user, Download $download): bool
    {
        $category = $download->category;

        // Author can always edit their own download
        if ($download->author_id === $user->id) {
            return true;
        }

        // System-level permissions
        if ($user->can('downloads.edit') || $user->can('downloads.manage')) {
            return true;
        }

        // Category-specific permissions
        return $user->can("downloads.{$category}.manage") || 
               $user->can("downloads.{$category}.edit");
    }

    /**
     * Determine if the user can view downloads in a specific category.
     * This ensures department isolation (HR staff only see HR downloads).
     */
    public function viewCategory(User $user, string $category): bool
    {
        // System-level users can view all categories
        if ($user->can('downloads.manage') || $user->can('downloads.edit')) {
            return true;
        }

        // Category-specific permissions
        return $user->can("downloads.{$category}.manage") || 
               $user->can("downloads.{$category}.edit") ||
               $user->can("downloads.{$category}.view");
    }

    /**
     * Determine if the user can delete downloads in a specific category.
     */
    public function deleteInCategory(User $user, Download $download): bool
    {
        $category = $download->category;

        // Author can delete their own download
        if ($download->author_id === $user->id) {
            return true;
        }

        // System-level permissions
        if ($user->can('downloads.manage')) {
            return true;
        }

        // Category-specific permissions (only managers can delete in category)
        return $user->can("downloads.{$category}.manage");
    }
}