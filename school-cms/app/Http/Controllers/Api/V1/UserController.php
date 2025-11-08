<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Models\ResourceRole;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends BaseController
{
    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $validator = Validator::make($request->all(), [
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:100',
            'search' => 'string|max:255',
            'role' => 'string|exists:roles,name',
            'resource_type' => 'string|in:activity,page,category,department',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = User::query()->with(['roles', 'resourceRoles.assignedBy']);

        // Search by name or email
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhereRaw("JSON_EXTRACT(name, '$.dv') LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("JSON_EXTRACT(name, '$.en') LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("JSON_EXTRACT(name, '$.ar') LIKE ?", ["%{$search}%"]);
            });
        }

        // Filter by system role
        if ($request->has('role')) {
            $query->role($request->role);
        }

        // Filter by resource type assignments
        if ($request->has('resource_type')) {
            $query->whereHas('resourceRoles', function ($q) use ($request) {
                $q->where('resource_type', $request->resource_type)->active();
            });
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $users = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return $this->paginatedResponse(
            $users,
            'Users retrieved successfully'
        );
    }

    public function store(Request $request)
    {
        $this->authorize('create', User::class);

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:users,email',
            'names' => 'required|array',
            'names.dv' => 'required|string|max:255',
            'names.en' => 'string|max:255',
            'names.ar' => 'string|max:255',
            'designations' => 'array',
            'designations.dv' => 'string|max:255',
            'designations.en' => 'string|max:255',
            'designations.ar' => 'string|max:255',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'system_roles' => 'array',
            'system_roles.*' => 'string|exists:roles,name',
            'resource_roles' => 'array',
            'resource_roles.*.resource_type' => 'required|string',
            'resource_roles.*.resource_id' => 'required',
            'resource_roles.*.role_type' => 'required|string',
            'resource_roles.*.expires_at' => 'nullable|date|after:now',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            $user = User::create([
                'email' => $request->email,
                'name' => $request->names,
                'designation' => $request->designations,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'is_active' => $request->boolean('is_active', true),
            ]);

            // Assign system roles
            if ($request->has('system_roles')) {
                $user->assignRole($request->system_roles);
            }

            // Assign resource roles
            if ($request->has('resource_roles')) {
                foreach ($request->resource_roles as $resourceRole) {
                    $this->permissionService->assignResourceRole(
                        $user,
                        $resourceRole['resource_type'],
                        $resourceRole['resource_id'],
                        $resourceRole['role_type'],
                        [],
                        isset($resourceRole['expires_at']) && $resourceRole['expires_at'] ? \Carbon\Carbon::parse($resourceRole['expires_at']) : null
                    );
                }
            }

            return $this->createdResponse(
                $this->formatUserResponse($user->fresh(['roles', 'resourceRoles'])),
                'User created successfully'
            );

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create user', [$e->getMessage()], 500, 'USER_CREATION_FAILED');
        }
    }

    public function show(User $user, Request $request)
    {
        $this->authorize('view', $user);

        return $this->successResponse(
            $this->formatUserResponse($user->load(['roles', 'resourceRoles.assignedBy'])),
            'User retrieved successfully'
        );
    }

    public function update(User $user, Request $request)
    {
        $this->authorize('update', $user);

        $validator = Validator::make($request->all(), [
            'email' => ['email', Rule::unique('users')->ignore($user->id)],
            'names' => 'array',
            'names.dv' => 'string|max:255',
            'names.en' => 'string|max:255',
            'names.ar' => 'string|max:255',
            'designations' => 'array',
            'designations.dv' => 'string|max:255',
            'designations.en' => 'string|max:255',
            'designations.ar' => 'string|max:255',
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8|confirmed',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            $updateData = $request->only(['email', 'phone', 'is_active']);
            
            if ($request->has('names')) {
                $updateData['name'] = $request->names;
            }
            
            if ($request->has('designations')) {
                $updateData['designation'] = $request->designations;
            }
            
            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            }

            $user->update($updateData);

            return $this->successResponse(
                $this->formatUserResponse($user->fresh(['roles', 'resourceRoles'])),
                'User updated successfully'
            );

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update user', [$e->getMessage()], 500, 'USER_UPDATE_FAILED');
        }
    }

    public function destroy(User $user, Request $request)
    {
        $this->authorize('delete', $user);

        try {
            $user->delete();
            return $this->successResponse(null, 'User deleted successfully');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete user', [$e->getMessage()], 500, 'USER_DELETION_FAILED');
        }
    }

    public function getRoles(User $user, Request $request)
    {
        $this->authorize('view', $user);

        $systemRoles = $user->roles->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'display_name' => $role->display_name ?? $role->name,
            ];
        });

        $resourceRoles = $user->resourceRoles()->active()->get()->map(function ($resourceRole) {
            return [
                'id' => $resourceRole->id,
                'resource_type' => $resourceRole->resource_type,
                'resource_id' => $resourceRole->getResourceIdentifierAttribute(),
                'resource_name' => $this->getResourceName($resourceRole),
                'role_type' => $resourceRole->role_type,
                'permissions' => $resourceRole->getAdditionalPermissions(),
                'assigned_at' => $resourceRole->assigned_at->toISOString(),
                'expires_at' => $resourceRole->expires_at?->toISOString(),
                'assigned_by' => [
                    'id' => $resourceRole->assignedBy->id,
                    'name' => $resourceRole->assignedBy->name,
                ],
            ];
        });

        return $this->successResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'system_roles' => $systemRoles,
            'resource_roles' => $resourceRoles,
            'all_permissions' => $user->getAllPermissions()->pluck('name'),
        ], 'User roles retrieved successfully');
    }

    public function assignRoles(User $user, Request $request)
    {
        $this->authorize('assignRoles', $user);

        $validator = Validator::make($request->all(), [
            'system_roles' => 'array',
            'system_roles.*' => 'string|exists:roles,name',
            'resource_roles' => 'array',
            'resource_roles.*.resource_type' => 'required|string',
            'resource_roles.*.resource_id' => 'required',
            'resource_roles.*.role_type' => 'required|string',
            'resource_roles.*.expires_at' => 'nullable|date|after:now',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            // Assign system roles (replace existing)
            if ($request->has('system_roles')) {
                $user->syncRoles($request->system_roles);
            }

            // Assign resource roles (replace existing)
            if ($request->has('resource_roles')) {
                // Remove existing resource roles
                foreach ($user->resourceRoles()->active()->get() as $existingRole) {
                    $this->permissionService->removeResourceRole(
                        $user,
                        $existingRole->resource_type,
                        $existingRole->getResourceIdentifierAttribute()
                    );
                }

                // Add new resource roles
                foreach ($request->resource_roles as $resourceRole) {
                    $this->permissionService->assignResourceRole(
                        $user,
                        $resourceRole['resource_type'],
                        $resourceRole['resource_id'],
                        $resourceRole['role_type'],
                        [],
                        isset($resourceRole['expires_at']) && $resourceRole['expires_at'] ? \Carbon\Carbon::parse($resourceRole['expires_at']) : null
                    );
                }
            }

            return $this->successResponse(
                $this->formatUserResponse($user->fresh(['roles', 'resourceRoles'])),
                'Roles assigned successfully'
            );

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to assign roles', [$e->getMessage()], 500, 'ROLE_ASSIGNMENT_FAILED');
        }
    }

    private function formatUserResponse(User $user): array
    {
        return [
            'id' => $user->id,
            'email' => $user->email,
            'names' => $user->getMultilingualName(),
            'designations' => is_array($user->designation) ? $user->designation : null,
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'system_roles' => $user->roles->pluck('name'),
            'resource_roles_count' => $user->resourceRoles()->active()->count(),
            'total_permissions_count' => $user->getAllPermissions()->count(),
            'created_at' => $user->created_at->toISOString(),
            'updated_at' => $user->updated_at->toISOString(),
        ];
    }

    private function getResourceName(ResourceRole $resourceRole): string
    {
        $identifier = $resourceRole->getResourceIdentifierAttribute();
        
        return match($resourceRole->resource_type) {
            'activity' => \App\Models\Activity::find($identifier)?->title['en'] ?? "Activity #{$identifier}",
            'page' => \App\Models\Page::find($identifier)?->title['en'] ?? "Page: {$identifier}",
            'category' => ucfirst($identifier),
            'department' => ucfirst($identifier),
            default => "{$resourceRole->resource_type}: {$identifier}"
        };
    }
}