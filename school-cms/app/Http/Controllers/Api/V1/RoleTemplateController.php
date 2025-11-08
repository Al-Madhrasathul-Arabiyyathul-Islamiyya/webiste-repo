<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\RoleTemplate;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;

class RoleTemplateController extends BaseController
{
    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', RoleTemplate::class);

        $validator = Validator::make($request->all(), [
            'category' => 'string|in:content,department,activity,custom',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = RoleTemplate::query();

        // Filter by category
        if ($request->has('category')) {
            $query->category($request->category);
        }

        // Filter by active status
        if ($request->has('is_active')) {
            if ($request->boolean('is_active')) {
                $query->active();
            } else {
                $query->where('is_active', false);
            }
        } else {
            $query->active(); // Default to active only
        }

        $templates = $query->orderBy('category')->orderBy('display_name')->get();

        // Group by category for easier frontend consumption
        $groupedTemplates = $templates->groupBy('category')->map(function ($categoryTemplates) {
            return $categoryTemplates->map(function ($template) {
                return $this->formatTemplateResponse($template);
            });
        });

        return $this->successResponse([
            'templates_by_category' => $groupedTemplates,
            'all_templates' => $templates->map(fn($template) => $this->formatTemplateResponse($template)),
            'total_count' => $templates->count(),
        ], 'Role templates retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', RoleTemplate::class);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:191|unique:role_templates,name',
            'display_name' => 'required|string|max:191',
            'description' => 'nullable|string|max:1000',
            'category' => 'required|string|in:content,department,activity,custom',
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'string|max:191',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        // Validate that all permissions exist or are valid patterns
        $invalidPermissions = [];
        foreach ($request->permissions as $permission) {
            if (!$this->isValidPermission($permission)) {
                $invalidPermissions[] = $permission;
            }
        }

        if (!empty($invalidPermissions)) {
            return $this->errorResponse(
                'Invalid permissions detected', 
                ['invalid_permissions' => $invalidPermissions], 
                422, 
                'INVALID_PERMISSIONS'
            );
        }

        try {
            $template = $this->permissionService->createRoleTemplate(
                $request->name,
                $request->display_name,
                $request->permissions,
                $request->category,
                $request->description
            );

            return $this->createdResponse(
                $this->formatTemplateResponse($template),
                'Role template created successfully'
            );

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create role template', [$e->getMessage()], 500, 'TEMPLATE_CREATION_FAILED');
        }
    }

    public function show(RoleTemplate $roleTemplate, Request $request)
    {
        $this->authorize('view', $roleTemplate);

        return $this->successResponse(
            $this->formatTemplateResponse($roleTemplate->load('roles')),
            'Role template retrieved successfully'
        );
    }

    public function update(RoleTemplate $roleTemplate, Request $request)
    {
        $this->authorize('update', $roleTemplate);

        $validator = Validator::make($request->all(), [
            'display_name' => 'string|max:191',
            'description' => 'nullable|string|max:1000',
            'category' => 'string|in:content,department,activity,custom',
            'permissions' => 'array|min:1',
            'permissions.*' => 'string|max:191',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        // Validate permissions if provided
        if ($request->has('permissions')) {
            $invalidPermissions = [];
            foreach ($request->permissions as $permission) {
                if (!$this->isValidPermission($permission)) {
                    $invalidPermissions[] = $permission;
                }
            }

            if (!empty($invalidPermissions)) {
                return $this->errorResponse(
                    'Invalid permissions detected', 
                    ['invalid_permissions' => $invalidPermissions], 
                    422, 
                    'INVALID_PERMISSIONS'
                );
            }
        }

        try {
            $roleTemplate->update($request->only([
                'display_name',
                'description', 
                'category',
                'permissions',
                'is_active',
            ]));

            return $this->successResponse(
                $this->formatTemplateResponse($roleTemplate->fresh()),
                'Role template updated successfully'
            );

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update role template', [$e->getMessage()], 500, 'TEMPLATE_UPDATE_FAILED');
        }
    }

    public function destroy(RoleTemplate $roleTemplate, Request $request)
    {
        $this->authorize('delete', $roleTemplate);

        try {
            // Check if template is in use
            $rolesUsingTemplate = $roleTemplate->roles()->count();
            if ($rolesUsingTemplate > 0) {
                return $this->errorResponse(
                    'Cannot delete role template that is currently in use',
                    ['roles_count' => $rolesUsingTemplate],
                    422,
                    'TEMPLATE_IN_USE'
                );
            }

            $roleTemplate->delete();
            return $this->successResponse(null, 'Role template deleted successfully');

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete role template', [$e->getMessage()], 500, 'TEMPLATE_DELETION_FAILED');
        }
    }

    public function getAvailablePermissions(Request $request)
    {
        $this->authorize('viewAny', RoleTemplate::class);

        $permissions = Permission::all()->groupBy('category');

        $formattedPermissions = $permissions->map(function ($categoryPermissions, $category) {
            return $categoryPermissions->map(function ($permission) {
                return [
                    'name' => $permission->name,
                    'description' => $permission->description,
                    'category' => $permission->category,
                    'resource_type' => $permission->resource_type,
                    'auto_created' => $permission->auto_created,
                ];
            });
        });

        return $this->successResponse([
            'permissions_by_category' => $formattedPermissions,
            'total_count' => Permission::count(),
            'permission_patterns' => $this->getPermissionPatterns(),
        ], 'Available permissions retrieved successfully');
    }

    public function duplicateTemplate(RoleTemplate $roleTemplate, Request $request)
    {
        $this->authorize('duplicate', $roleTemplate);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:191|unique:role_templates,name',
            'display_name' => 'required|string|max:191',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            $newTemplate = $this->permissionService->createRoleTemplate(
                $request->name,
                $request->display_name,
                $roleTemplate->permissions,
                $roleTemplate->category,
                $roleTemplate->description . ' (Copy)'
            );

            return $this->createdResponse(
                $this->formatTemplateResponse($newTemplate),
                'Role template duplicated successfully'
            );

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to duplicate role template', [$e->getMessage()], 500, 'TEMPLATE_DUPLICATION_FAILED');
        }
    }

    private function formatTemplateResponse(RoleTemplate $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'display_name' => $template->display_name,
            'description' => $template->description,
            'category' => $template->category,
            'permissions' => $template->permissions,
            'permission_count' => $template->permission_count,
            'is_active' => $template->is_active,
            'roles_count' => $template->roles()->count(),
            'created_at' => $template->created_at->toISOString(),
            'updated_at' => $template->updated_at->toISOString(),
        ];
    }

    private function isValidPermission(string $permission): bool
    {
        // Check if permission exists
        if (Permission::where('name', $permission)->exists()) {
            return true;
        }

        // Check if it's a valid permission pattern
        return $this->isValidPermissionPattern($permission);
    }

    private function isValidPermissionPattern(string $permission): bool
    {
        // Allow wildcard patterns
        if (str_contains($permission, '*')) {
            return true;
        }

        // Allow resource placeholder patterns
        if (str_contains($permission, '{resource}')) {
            return true;
        }

        // Standard permission format: resource.action
        return preg_match('/^[a-z_]+\.[a-z_]+$/', $permission);
    }

    private function getPermissionPatterns(): array
    {
        return [
            'wildcards' => [
                'news.*' => 'All news permissions',
                'galleries.*' => 'All gallery permissions', 
                'events.*' => 'All event permissions',
            ],
            'resource_patterns' => [
                '{resource}.manage' => 'Manage specific resource',
                '{resource}.edit' => 'Edit specific resource',
                '{resource}.create' => 'Create content for specific resource',
                '{resource}.view' => 'View specific resource',
            ],
            'category_patterns' => [
                'galleries.{category}.manage' => 'Manage specific gallery category',
                'news.{category}.publish' => 'Publish news in specific category',
                'downloads.{category}.manage' => 'Manage downloads in specific category',
            ],
        ];
    }
}