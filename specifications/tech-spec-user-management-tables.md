#### 2.5 User Management Tables

The user management and authorization system is built upon a combination of Laravel's built-in authentication, Spatie's Laravel Permission package, and custom models for resource-specific roles.

```sql
users
- id (PK)
- name_dv
- name_ar
- name_en
- designation_dv
- designation_ar
- designation_en
- email
- google_id
- password (nullable, for local auth)
- status
- created_at
- updated_at

roles (from spatie/laravel-permission)
- id (PK)
- name (VARCHAR)
- guard_name (VARCHAR)
- created_at
- updated_at

permissions (from spatie/laravel-permission)
- id (PK)
- name (VARCHAR)
- guard_name (VARCHAR)
- created_at
- updated_at

model_has_roles (from spatie/laravel-permission)
- role_id (FK roles)
- model_type (VARCHAR)
- model_id (BIGINT)

model_has_permissions (from spatie/laravel-permission)
- permission_id (FK permissions)
- model_type (VARCHAR)
- model_id (BIGINT)

role_has_permissions (from spatie/laravel-permission)
- permission_id (FK permissions)
- role_id (FK roles)

role_templates
- id (PK)
- name (VARCHAR)
- display_name (VARCHAR)
- description (TEXT)
- category (ENUM: 'content','department','activity','custom')
- permissions (JSON) -- Array of permission names
- is_active (BOOLEAN)
- created_at
- updated_at

resource_roles
- id (PK)
- user_id (FK users)
- resource_type (VARCHAR) -- e.g., 'activity', 'page'
- resource_id (BIGINT, nullable) -- ID of the specific resource
- resource_identifier (VARCHAR, nullable) -- Slug or string identifier for resource
- role_type (VARCHAR) -- e.g., 'moderator', 'editor'
- permissions (JSON, nullable) -- Additional permissions for this specific assignment
- assigned_by (FK users)
- expires_at (TIMESTAMP, nullable)
- created_at
- updated_at
```