#### 3.2 Permission System

The system utilizes a robust permission system built on Spatie's Laravel Permission package, extended with custom resource-specific roles and templates.

**Key Components:**
- **Spatie Roles & Permissions:** Core role-based access control (RBAC) for global permissions (e.g., 'super_admin', 'admin').
- **Role Templates:** Predefined sets of permissions and display names for common roles (e.g., 'moderator', 'editor'). These are managed via the `RoleTemplate` model.
- **Resource Roles:** Dynamic roles assigned to users for specific resources (e.g., a user being an 'editor' for a particular 'activity' or 'page'). These are managed via the `ResourceRole` model.
- **UniversalPermissionService:** A central service responsible for managing the creation, assignment, and checking of permissions and roles across various resource types.

**Role Types:**
- **Global Roles:** Defined directly in the Spatie system (e.g., Super Admin, Admin, Editor, Author).
- **Resource-Specific Roles:** Dynamically created and assigned based on Role Templates for individual resources. Examples include:
    - Activity Moderator: Manages a specific activity (e.g., `activity.club_name.manage`).
    - Page Editor: Edits a specific page (e.g., `page.about_us.edit`).
    - Category Manager: Manages content within a specific category (e.g., `category.sports.manage`).

**Permission Structure:**
Permissions follow a hierarchical and resource-specific naming convention:
- **Global Permissions:** e.g., `users.manage`, `settings.manage`.
- **Resource-Specific Permissions:** Dynamically generated based on resource type, identifier, and action.
    - Format: `{resource_type}.{resource_identifier}.{action}`
    - Examples:
        - `news.create`, `news.edit`, `news.publish`
        - `activity.media_club.manage`, `activity.media_club.create`, `activity.media_club.edit`
        - `gallery.create`, `gallery.edit`, `gallery.publish`
        - `downloads.hr.manage`, `downloads.admin.manage`, `downloads.academic.manage`
        - `page.about_us.edit`, `page.about_us.publish`
        - `category.sports.manage`, `category.sports.create`
        - `department.hr.lead`, `department.hr.coordinate`

**Authorization Flow:**
1. User attempts an action.
2. The system checks if the user has the required global permission.
3. If not, it checks if the user has a resource-specific role for the target resource.
4. If a resource-specific role exists, it checks if that role grants the required permission.
5. The `UniversalPermissionService` encapsulates this logic, providing a unified interface for permission checks.
