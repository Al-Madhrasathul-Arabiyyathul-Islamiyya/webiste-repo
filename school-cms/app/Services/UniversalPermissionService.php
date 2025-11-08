<?php

namespace App\Services;

use App\Models\User;
use App\Models\ResourceRole;
use App\Models\RoleTemplate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class UniversalPermissionService
{
    /**
     * Create permissions for any resource type
     */
    public function createResourcePermissions(
        string $resourceType, 
        int|string $resourceId, 
        string $resourceName, 
        array $customPermissionPatterns = null
    ): Collection {
        $patterns = $customPermissionPatterns ?? $this->getDefaultPermissionPatterns($resourceType);
        $permissions = collect();
        
        foreach ($patterns as $action => $descriptionTemplate) {
            $permissionName = $this->buildPermissionName($resourceType, $resourceId, $action);
            $description = str_replace('{resource}', $resourceName, $descriptionTemplate);
            
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName],
                [
                    'description' => $description,
                    'category' => 'resource',
                    'resource_type' => $resourceType,
                    'resource_id' => is_numeric($resourceId) ? $resourceId : null,
                    'resource_identifier' => is_string($resourceId) ? $resourceId : null,
                    'auto_created' => true,
                    'guard_name' => 'web',
                ]
            );
            
            $permissions->push($permission);
        }
        
        return $permissions;
    }
    
    /**
     * Create role templates for resource type
     */
    public function createResourceRoles(
        string $resourceType,
        int|string $resourceId,
        string $resourceName,
        array $customRoleTemplates = null
    ): Collection {
        $templates = $customRoleTemplates ?? $this->getDefaultRoleTemplates($resourceType);
        $roles = collect();
        
        foreach ($templates as $roleType => $config) {
            $roleName = $this->buildRoleName($resourceType, $resourceId, $roleType);
            $displayName = str_replace('{resource}', $resourceName, $config['display_name']);
            
            $role = Role::firstOrCreate(
                ['name' => $roleName],
                [
                    'display_name' => $displayName,
                    'resource_type' => $resourceType,
                    'resource_id' => is_numeric($resourceId) ? $resourceId : null,
                    'resource_identifier' => is_string($resourceId) ? $resourceId : null,
                    'auto_created' => true,
                    'guard_name' => 'web',
                ]
            );
            
            // Assign permissions to role
            $permissions = collect($config['permissions'])->map(function ($permission) use ($resourceType, $resourceId) {
                return $this->buildPermissionName($resourceType, $resourceId, $permission);
            })->toArray();
            
            $role->syncPermissions($permissions);
            $roles->push($role);
        }
        
        return $roles;
    }
    
    /**
     * Assign user to resource-specific role
     */
    public function assignResourceRole(
        User $user, 
        string $resourceType, 
        int|string $resourceId, 
        string $roleType,
        array $additionalPermissions = [],
        ?\Carbon\Carbon $expiresAt = null
    ): ResourceRole {
        // Remove existing resource role for this user/resource combination
        $this->removeResourceRole($user, $resourceType, $resourceId);
        
        // Get permissions from role template
        $template = RoleTemplate::where('name', $roleType)->first();
        $templatePermissions = $template ? $template->permissions : [];
        
        // Merge template permissions with additional permissions
        $allPermissions = array_unique(array_merge($templatePermissions, $additionalPermissions));
        
        // Create resource role assignment
        $resourceRole = ResourceRole::create([
            'user_id' => $user->id,
            'resource_type' => $resourceType,
            'resource_id' => is_numeric($resourceId) ? $resourceId : null,
            'resource_identifier' => is_string($resourceId) ? $resourceId : null,
            'role_type' => $roleType,
            'permissions' => !empty($allPermissions) ? $allPermissions : null,
            'assigned_by' => auth()->id() ?? $user->id, // Fallback for testing
            'expires_at' => $expiresAt,
        ]);
        
        // Assign the actual Spatie role to the user
        $roleName = $this->buildRoleName($resourceType, $resourceId, $roleType);
        $spatieRole = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']); // Ensure the Spatie Role exists

        $user->assignRole($spatieRole);

        // Sync permissions from the ResourceRole to the Spatie Role
        if ($resourceRole->permissions) {
            $spatiePermissions = collect($resourceRole->permissions)->map(function ($permissionName) use ($resourceType, $resourceId) {
                // Ensure the Spatie Permission exists (it should have been created by createResourcePermissions)
                return Permission::firstOrCreate(['name' => $this->buildPermissionName($resourceType, $resourceId, $permissionName), 'guard_name' => 'web']);
            })->pluck('name')->toArray(); // Get only the names of the permissions

            $spatieRole->syncPermissions($spatiePermissions);
        }
        
        return $resourceRole;
    }
    
    /**
     * Remove user from resource role
     */
    public function removeResourceRole(
        User $user, 
        string $resourceType, 
        int|string $resourceId
    ): bool {
        // Find existing resource role
        $resourceRole = $user->resourceRoles()
            ->forResource($resourceType, $resourceId)
            ->first();
            
        if (!$resourceRole) {
            return false;
        }
        
        // Remove Spatie role from user
        $roleName = $this->buildRoleName($resourceType, $resourceId, $resourceRole->role_type);
        if ($user->hasRole($roleName)) {
            $user->removeRole($roleName);
        }
        
        // Delete resource role assignment
        return $resourceRole->delete();
    }
    
    /**
     * Check if user has permission for specific resource
     */
    public function userHasResourcePermission(
        User $user, 
        string $resourceType, 
        int|string $resourceId, 
        string $action
    ): bool {
        // Build permission name
        $permission = $this->buildPermissionName($resourceType, $resourceId, $action);
        
        // Check global permissions first (super admin, admin, etc.)
        if ($user->can($permission)) {
            return true;
        }
        
        // Check resource-specific permissions
        $resourceRole = $user->resourceRoles()
            ->active()
            ->forResource($resourceType, $resourceId)
            ->first();
            
        if (!$resourceRole) {
            return false;
        }
        
        // Check if user's resource role has this permission
        $roleName = $this->buildRoleName($resourceType, $resourceId, $resourceRole->role_type);
        if ($user->hasRole($roleName)) {
            return true;
        }
        
        // Check if the action is directly in the resource role's permissions
        if ($resourceRole->permissions && in_array($action, $resourceRole->permissions)) {
            return true;
        }
        
        // Check if the full permission name is in additional permissions
        if ($resourceRole->permissions && in_array($permission, $resourceRole->permissions)) {
            return true;
        }
        
        // Try alternative formats (underscore vs dash conversion)
        $altPermission = str_contains($permission, '_') ? 
            str_replace('_', '-', $permission) : 
            str_replace('-', '_', $permission);
        
        if ($resourceRole->permissions && in_array($altPermission, $resourceRole->permissions)) {
            return true;
        }
        
        // Check additional permissions (for full permission names)
        return $resourceRole->hasAdditionalPermission($permission) || 
               $resourceRole->hasAdditionalPermission($altPermission);
    }
    
    /**
     * Get all resource roles for a user
     */
    public function getUserResourceRoles(User $user): Collection
    {
        return $user->resourceRoles()
            ->active()
            ->with(['user', 'assignedBy'])
            ->orderBy('resource_type')
            ->orderBy('assigned_at', 'desc')
            ->get();
    }
    
    /**
     * Get users with roles for a specific resource
     */
    public function getResourceRoleAssignments(
        string $resourceType, 
        int|string $resourceId
    ): Collection {
        return ResourceRole::forResource($resourceType, $resourceId)
            ->active()
            ->with(['user', 'assignedBy'])
            ->orderBy('role_type')
            ->orderBy('assigned_at')
            ->get();
    }
    
    /**
     * Create a custom role template
     */
    public function createRoleTemplate(
        string $name,
        string $displayName, 
        array $permissions,
        string $category = 'custom',
        ?string $description = null
    ): RoleTemplate {
        return RoleTemplate::create([
            'name' => $name,
            'display_name' => $displayName,
            'description' => $description,
            'category' => $category,
            'permissions' => $permissions,
            'is_active' => true,
        ]);
    }
    
    /**
     * Create a role from a template for a specific resource
     */
    public function createRoleFromTemplate(RoleTemplate $template, string $resourceType, int|string $resourceId, string $resourceName): Role
    {
        $identifier = is_numeric($resourceId) ? 
            $this->getResourceSlug($resourceType, $resourceId) : 
            $resourceId;
            
        $roleName = $this->buildRoleName($resourceType, $identifier, 'moderator');
        
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            [
                'guard_name' => 'web',
                'template_id' => $template->id,
                'resource_type' => $resourceType,
                'resource_id' => is_numeric($resourceId) ? $resourceId : null,
                'resource_identifier' => is_string($resourceId) ? $resourceId : null,
                'auto_created' => true,
            ]
        );
        
        // Assign permissions from template
        foreach ($template->permissions as $permissionName) {
            $permission = Permission::where('name', $permissionName)->first();
            if ($permission && !$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }
        
        return $role;
    }
    
    /**
     * Clean up expired roles
     */
    public function cleanupExpiredRoles(): int
    {
        $expiredRoles = ResourceRole::expired()->get();
        $cleanedCount = 0;
        
        foreach ($expiredRoles as $resourceRole) {
            $user = $resourceRole->user;
            $roleName = $this->buildRoleName(
                $resourceRole->resource_type, 
                $resourceRole->getResourceIdentifierAttribute(), 
                $resourceRole->role_type
            );
            
            // Remove Spatie role
            if ($user && $user->hasRole($roleName)) {
                $user->removeRole($roleName);
            }
            
            // Delete expired resource role
            $resourceRole->delete();
            $cleanedCount++;
        }
        
        return $cleanedCount;
    }
    
    /**
     * Clean up permissions and roles for deleted resource
     */
    public function cleanupResourcePermissions(string $resourceType, int|string $resourceId): void
    {
        DB::transaction(function () use ($resourceType, $resourceId) {
            // Remove all resource roles for this resource
            $resourceRoles = ResourceRole::forResource($resourceType, $resourceId)->get();
            foreach ($resourceRoles as $resourceRole) {
                $this->removeResourceRole($resourceRole->user, $resourceType, $resourceId);
            }
            
            // Delete auto-created permissions
            Permission::where('resource_type', $resourceType)
                ->where(function ($query) use ($resourceId) {
                    if (is_numeric($resourceId)) {
                        $query->where('resource_id', $resourceId);
                    } else {
                        $query->where('resource_identifier', $resourceId);
                    }
                })
                ->where('auto_created', true)
                ->delete();
                
            // Delete auto-created roles
            Role::where('resource_type', $resourceType)
                ->where(function ($query) use ($resourceId) {
                    if (is_numeric($resourceId)) {
                        $query->where('resource_id', $resourceId);
                    } else {
                        $query->where('resource_identifier', $resourceId);
                    }
                })
                ->where('auto_created', true)
                ->delete();
        });
    }
    
    private function getDefaultPermissionPatterns(string $resourceType): array
    {
        return match($resourceType) {
            'activity' => [
                'manage' => 'Manage {resource}',
                'edit' => 'Edit {resource} content',
                'create' => 'Create {resource} content',
                'view' => 'View {resource} content'
            ],
            'page' => [
                'edit' => 'Edit {resource}',
                'publish' => 'Publish {resource}',
                'view' => 'View {resource}'
            ],
            'category' => [
                'manage' => 'Manage {resource}',
                'create' => 'Create content in {resource}',
                'featured' => 'Feature content in {resource}',
                'view' => 'View {resource} content'
            ],
            'department' => [
                'lead' => 'Lead {resource}',
                'coordinate' => 'Coordinate {resource} activities',
                'report' => 'Generate {resource} reports',
                'view' => 'View {resource} content'
            ],
            default => [
                'manage' => 'Manage {resource}',
                'edit' => 'Edit {resource}',
                'view' => 'View {resource}'
            ]
        };
    }
    
    private function getDefaultRoleTemplates(string $resourceType): array
    {
        return match($resourceType) {
            'activity' => [
                'moderator' => [
                    'display_name' => '{resource} Moderator',
                    'permissions' => ['manage', 'edit', 'create', 'view']
                ],
                'editor' => [
                    'display_name' => '{resource} Editor',
                    'permissions' => ['edit', 'create', 'view']
                ],
                'author' => [
                    'display_name' => '{resource} Author', 
                    'permissions' => ['create', 'view']
                ]
            ],
            'page' => [
                'editor' => [
                    'display_name' => '{resource} Editor',
                    'permissions' => ['edit', 'publish', 'view']
                ],
                'reviewer' => [
                    'display_name' => '{resource} Reviewer',
                    'permissions' => ['view']
                ]
            ],
            'category' => [
                'manager' => [
                    'display_name' => '{resource} Manager',
                    'permissions' => ['manage', 'create', 'featured', 'view']
                ],
                'coordinator' => [
                    'display_name' => '{resource} Coordinator',
                    'permissions' => ['create', 'view']
                ]
            ],
            'department' => [
                'coordinator' => [
                    'display_name' => '{resource} Coordinator',
                    'permissions' => ['lead', 'coordinate', 'report', 'view']
                ],
                'assistant' => [
                    'display_name' => '{resource} Assistant',
                    'permissions' => ['coordinate', 'view']
                ]
            ],
            default => [
                'manager' => [
                    'display_name' => '{resource} Manager',
                    'permissions' => ['manage', 'edit', 'view']
                ]
            ]
        };
    }
    
    private function buildPermissionName(string $resourceType, int|string $resourceId, string $action): string
    {
        $identifier = $this->getResourceSlug($resourceType, $resourceId);
        
        return match($resourceType) {
            'page' => "pages." . str_replace('-', '_', $identifier) . ".{$action}",
            'category' => "{$resourceType}.{$identifier}.{$action}",
            'department' => "{$resourceType}.{$identifier}.{$action}",
            default => "{$resourceType}.{$identifier}.{$action}"
        };
    }
    
    private function buildRoleName(string $resourceType, int|string $resourceId, string $roleType): string
    {
        $identifier = $this->getResourceSlug($resourceType, $resourceId);
        $identifier = str_replace('-', '_', $identifier); // Convert dashes to underscores for role names
        return "{$identifier}_{$roleType}";
    }
    
    private function getResourceSlug(string $resourceType, int|string $resourceId): string
    {
        if (is_string($resourceId)) {
            return $resourceId;
        }
        
        // For numeric IDs, try to get the slug from the actual resource
        return match($resourceType) {
            'activity' => \App\Models\Activity::find($resourceId)?->slug ?? "activity_{$resourceId}",
            'page' => \App\Models\Page::find($resourceId)?->slug ?? "page_{$resourceId}",
            default => "{$resourceType}_{$resourceId}"
        };
    }
}