<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Models\ResourceRole;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ResourceRoleController extends BaseController
{
    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}

    /**
     * List roles for any resource type
     * GET /api/v1/resources/{resourceType}/{resourceId}/roles
     */
    public function index(string $resourceType, string $resourceId, Request $request)
    {
        $this->authorize('manageResourceType', ['resource_type' => $resourceType]);

        try {
            $assignments = $this->permissionService->getResourceRoleAssignments($resourceType, $resourceId);
            
            // Group assignments by role type
            $groupedAssignments = $assignments->groupBy('role_type');
            
            // Get available role types for this resource type
            $availableRoles = $this->getAvailableRoleTypes($resourceType);
            
            // Get resource information
            $resourceInfo = $this->getResourceInfo($resourceType, $resourceId);
            
            return $this->successResponse([
                'resource' => $resourceInfo,
                'available_roles' => $availableRoles,
                'assignments' => $groupedAssignments->map(function ($assignments, $roleType) {
                    return $assignments->map(function ($assignment) {
                        return [
                            'id' => $assignment->id,
                            'user' => [
                                'id' => $assignment->user->id,
                                'name' => $assignment->user->name,
                                'email' => $assignment->user->email,
                            ],
                            'role_type' => $assignment->role_type,
                            'additional_permissions' => $assignment->getAdditionalPermissions(),
                            'assigned_at' => $assignment->assigned_at->toISOString(),
                            'expires_at' => $assignment->expires_at?->toISOString(),
                            'assigned_by' => [
                                'id' => $assignment->assignedBy->id,
                                'name' => $assignment->assignedBy->name,
                            ],
                        ];
                    });
                }),
                'permissions' => $this->getResourcePermissions($resourceType, $resourceId),
                'available_users' => $this->getAvailableUsers($resourceType, $resourceId),
            ], 'Resource roles retrieved successfully');
            
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to retrieve resource roles', [$e->getMessage()], 500, 'RESOURCE_ROLES_RETRIEVAL_FAILED');
        }
    }

    /**
     * Assign user to resource role
     * POST /api/v1/resources/{resourceType}/{resourceId}/roles/{userId}
     */
    public function store(string $resourceType, string $resourceId, User $user, Request $request)
    {
        $this->authorize('manageResourceType', ['resource_type' => $resourceType]);

        $validator = Validator::make($request->all(), [
            'role_type' => 'required|string|max:191',
            'additional_permissions' => 'array',
            'additional_permissions.*' => 'string|max:191',
            'expires_at' => 'nullable|date|after:now',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        // Validate role type is available for this resource type
        $availableRoles = $this->getAvailableRoleTypes($resourceType);
        if (!in_array($request->role_type, $availableRoles)) {
            return $this->errorResponse(
                'Invalid role type for this resource',
                ['available_roles' => $availableRoles],
                422,
                'INVALID_ROLE_TYPE'
            );
        }

        // Check if user already has a role for this resource
        if ($user->hasResourceRole($resourceType, $resourceId)) {
            return $this->errorResponse(
                'User already has a role for this resource',
                null,
                409,
                'USER_ALREADY_HAS_ROLE'
            );
        }

        try {
            $resourceRole = $this->permissionService->assignResourceRole(
                $user,
                $resourceType,
                $resourceId,
                $request->role_type,
                $request->get('additional_permissions', []),
                $request->expires_at ? \Carbon\Carbon::parse($request->expires_at) : null
            );

            return $this->createdResponse([
                'id' => $resourceRole->id,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'resource_type' => $resourceRole->resource_type,
                'resource_id' => $resourceRole->getResourceIdentifierAttribute(),
                'role_type' => $resourceRole->role_type,
                'additional_permissions' => $resourceRole->getAdditionalPermissions(),
                'assigned_at' => $resourceRole->assigned_at->toISOString(),
                'expires_at' => $resourceRole->expires_at?->toISOString(),
            ], 'Resource role assigned successfully');

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to assign resource role', [$e->getMessage()], 500, 'RESOURCE_ROLE_ASSIGNMENT_FAILED');
        }
    }

    /**
     * Update user's role in resource
     * PUT /api/v1/resources/{resourceType}/{resourceId}/roles/{userId}
     */
    public function update(string $resourceType, string $resourceId, User $user, Request $request)
    {
        $this->authorize('manageResourceType', ['resource_type' => $resourceType]);

        $validator = Validator::make($request->all(), [
            'role_type' => 'required|string|max:191',
            'additional_permissions' => 'array',
            'additional_permissions.*' => 'string|max:191',
            'expires_at' => 'nullable|date|after:now',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        // Find existing resource role
        $resourceRole = $user->getResourceRole($resourceType, $resourceId);
        if (!$resourceRole) {
            return $this->notFoundResponse('Resource role assignment');
        }

        // Validate role type
        $availableRoles = $this->getAvailableRoleTypes($resourceType);
        if (!in_array($request->role_type, $availableRoles)) {
            return $this->errorResponse(
                'Invalid role type for this resource',
                ['available_roles' => $availableRoles],
                422,
                'INVALID_ROLE_TYPE'
            );
        }

        try {
            // Remove old role and assign new one
            $this->permissionService->removeResourceRole($user, $resourceType, $resourceId);
            
            $newResourceRole = $this->permissionService->assignResourceRole(
                $user,
                $resourceType,
                $resourceId,
                $request->role_type,
                $request->get('additional_permissions', []),
                $request->expires_at ? \Carbon\Carbon::parse($request->expires_at) : null
            );

            return $this->successResponse([
                'id' => $newResourceRole->id,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'resource_type' => $newResourceRole->resource_type,
                'resource_id' => $newResourceRole->getResourceIdentifierAttribute(),
                'role_type' => $newResourceRole->role_type,
                'additional_permissions' => $newResourceRole->getAdditionalPermissions(),
                'assigned_at' => $newResourceRole->assigned_at->toISOString(),
                'expires_at' => $newResourceRole->expires_at?->toISOString(),
            ], 'Resource role updated successfully');

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update resource role', [$e->getMessage()], 500, 'RESOURCE_ROLE_UPDATE_FAILED');
        }
    }

    /**
     * Remove user from resource role
     * DELETE /api/v1/resources/{resourceType}/{resourceId}/roles/{userId}
     */
    public function destroy(string $resourceType, string $resourceId, User $user, Request $request)
    {
        $this->authorize('manageResourceType', ['resource_type' => $resourceType]);

        try {
            $removed = $this->permissionService->removeResourceRole($user, $resourceType, $resourceId);
            
            if (!$removed) {
                return $this->notFoundResponse('Resource role assignment');
            }

            return $this->successResponse(null, 'Resource role removed successfully');

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to remove resource role', [$e->getMessage()], 500, 'RESOURCE_ROLE_REMOVAL_FAILED');
        }
    }


    private function getResourceInfo(string $resourceType, string $resourceId): array
    {
        $resourceName = $this->getResourceName($resourceType, $resourceId);
        
        return [
            'type' => $resourceType,
            'id' => $resourceId,
            'name' => $resourceName,
            'identifier' => $resourceId,
        ];
    }

    private function getResourceName(string $resourceType, string $resourceId): string
    {
        return match($resourceType) {
            'activity' => \App\Models\Activity::find($resourceId)?->title['en'] ?? "Activity #{$resourceId}",
            'page' => \App\Models\Page::find($resourceId)?->title['en'] ?? "Page: {$resourceId}",
            'category' => ucfirst($resourceId),
            'department' => ucfirst($resourceId),
            default => "{$resourceType}: {$resourceId}"
        };
    }

    private function getAvailableRoleTypes(string $resourceType): array
    {
        return match($resourceType) {
            'activity' => ['moderator', 'editor', 'author'],
            'page' => ['editor', 'reviewer'],
            'category' => ['manager', 'coordinator'],
            'department' => ['coordinator', 'assistant'],
            default => ['manager', 'member']
        };
    }

    private function getResourcePermissions(string $resourceType, string $resourceId): array
    {
        // Get available role types and their permissions
        $roleTypes = $this->getAvailableRoleTypes($resourceType);
        $permissions = [];
        
        foreach ($roleTypes as $roleType) {
            $permissions[$roleType] = $this->getRolePermissions($resourceType, $resourceId, $roleType);
        }
        
        return $permissions;
    }

    private function getRolePermissions(string $resourceType, string $resourceId, string $roleType): array
    {
        $identifier = is_numeric($resourceId) ? 
            $this->getResourceSlug($resourceType, $resourceId) : 
            $resourceId;
        
        return match($resourceType) {
            'activity' => match($roleType) {
                'moderator' => ["{$identifier}.manage", "{$identifier}.edit", "{$identifier}.create", "{$identifier}.view"],
                'editor' => ["{$identifier}.edit", "{$identifier}.create", "{$identifier}.view"],
                'author' => ["{$identifier}.create", "{$identifier}.view"],
                default => ["{$identifier}.view"]
            },
            'page' => match($roleType) {
                'editor' => ["pages.{$identifier}.edit", "pages.{$identifier}.publish", "pages.{$identifier}.view"],
                'reviewer' => ["pages.{$identifier}.view"],
                default => ["pages.{$identifier}.view"]
            },
            default => ["{$identifier}.{$roleType}"]
        };
    }

    private function getResourceSlug(string $resourceType, string $resourceId): string
    {
        return match($resourceType) {
            'activity' => \App\Models\Activity::find($resourceId)?->slug ?? "activity_{$resourceId}",
            'page' => \App\Models\Page::find($resourceId)?->slug ?? "page_{$resourceId}",
            default => "{$resourceType}_{$resourceId}"
        };
    }

    private function getAvailableUsers(string $resourceType, string $resourceId): array
    {
        // Get users who don't already have a role for this resource
        $usersWithRoles = ResourceRole::forResource($resourceType, $resourceId)
            ->active()
            ->pluck('user_id')
            ->toArray();

        return User::whereNotIn('id', $usersWithRoles)
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(50) // Limit for performance
            ->get(['id', 'name', 'email'])
            ->toArray();
    }
}