### 2. Database Schema

This section outlines the database schema, reflecting the current state of the application as defined in `mysql-schema.sql`.

#### Core Tables

```sql
activities
- id (PK)
- slug (VARCHAR)
- featured (BOOLEAN)
- established_date (DATE)
- meeting_schedule (VARCHAR)
- contact_email (VARCHAR)
- contact_phone (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- author_id (FK users)
- activity_type_id (FK activity_types)
- content_status_id (FK content_statuses)

activity_post_types
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

activity_types
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

announcement_priorities
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

announcement_types
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

announcements
- id (PK)
- slug (VARCHAR)
- featured (BOOLEAN)
- sticky (BOOLEAN)
- author_id (FK users)
- published_at (DATETIME)
- expires_at (DATETIME)
- requires_acknowledgment (BOOLEAN)
- view_count (INTEGER)
- acknowledgment_count (INTEGER)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- announcement_priority_id (FK announcement_priorities)
- announcement_type_id (FK announcement_types)
- content_status_id (FK content_statuses)
- audience_type_id (FK audience_types)

audience_types
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

cache
- key (PK, VARCHAR)
- value (MEDIUMTEXT)
- expiration (INTEGER)

cache_locks
- key (PK, VARCHAR)
- owner (VARCHAR)
- expiration (INTEGER)

content_statuses
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

download_categories
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

download_file_types
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- mime_type (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

downloads
- id (PK)
- slug (VARCHAR)
- file_size (INTEGER)
- file_url (VARCHAR)
- requires_login (BOOLEAN)
- download_count (INTEGER)
- version (VARCHAR)
- expiry_date (DATETIME)
- featured (BOOLEAN)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- author_id (FK users)
- published_at (DATETIME)
- download_category_id (FK download_categories)
- download_file_type_id (FK download_file_types)
- content_status_id (FK content_statuses)

event_statuses
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

events
- id (PK)
- slug (VARCHAR)
- is_featured (BOOLEAN)
- event_start (DATETIME)
- event_end (DATETIME)
- venue (VARCHAR)
- is_all_day (BOOLEAN)
- published_at (DATETIME)
- author_id (FK users)
- meta (JSON)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- content_status_id (FK content_statuses)
- event_status_id (FK event_statuses)

failed_jobs
- id (PK, BIGINT)
- uuid (VARCHAR)
- connection (TEXT)
- queue (TEXT)
- payload (LONGTEXT)
- exception (LONGTEXT)
- failed_at (TIMESTAMP)

galleries
- id (PK)
- slug (VARCHAR)
- featured (BOOLEAN)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- author_id (FK users)
- published_at (DATETIME)
- event_date (DATETIME)
- location (VARCHAR)
- photographer (VARCHAR)
- total_photos (INTEGER)
- view_count (INTEGER)
- download_count (INTEGER)
- gallery_category_id (FK gallery_categories)
- content_status_id (FK content_statuses)

gallery_categories
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

job_batches
- id (PK, VARCHAR)
- name (VARCHAR)
- total_jobs (INTEGER)
- pending_jobs (INTEGER)
- failed_jobs (INTEGER)
- failed_job_ids (LONGTEXT)
- options (MEDIUMTEXT)
- cancelled_at (INTEGER)
- created_at (INTEGER)
- finished_at (INTEGER)

jobs
- id (PK, BIGINT)
- queue (VARCHAR)
- payload (LONGTEXT)
- attempts (TINYINT)
- reserved_at (INTEGER)
- available_at (INTEGER)
- created_at (INTEGER)

keywords
- id (PK)
- content_id (BIGINT)
- content_type (VARCHAR)
- language (VARCHAR)
- keyword (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

media
- id (PK)
- mediable_type (VARCHAR)
- mediable_id (BIGINT)
- collection_name (VARCHAR)
- name (VARCHAR)
- file_name (VARCHAR)
- mime_type (VARCHAR)
- disk (VARCHAR)
- size (BIGINT)
- manipulations (JSON)
- custom_properties (JSON)
- generated_conversions (JSON)
- responsive_images (JSON)
- order_column (INTEGER)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

mediables
- id (PK)
- media_id (FK media)
- mediable_id (BIGINT)
- mediable_type (VARCHAR)
- collection (VARCHAR)
- sort_order (INTEGER)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

metas
- id (PK)
- metable_id (BIGINT)
- metable_type (VARCHAR)
- key (VARCHAR)
- value (LONGTEXT)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

migrations
- id (PK, INTEGER)
- migration (VARCHAR)
- batch (INTEGER)

model_has_permissions
- permission_id (PK, FK permissions)
- model_type (PK, VARCHAR)
- model_id (PK, BIGINT)

model_has_roles
- role_id (PK, FK roles)
- model_type (PK, VARCHAR)
- model_id (PK, BIGINT)

news
- id (PK)
- slug (VARCHAR)
- tags (JSON)
- featured (BOOLEAN)
- published_at (DATETIME)
- view_count (INTEGER)
- share_count (INTEGER)
- author_id (FK users)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- news_category_id (FK news_categories)
- content_status_id (FK content_statuses)

news_categories
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

page_content_types
- id (PK)
- name (VARCHAR)
- display_name_en (VARCHAR)
- display_name_dv (VARCHAR)
- display_name_ar (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

pages
- id (PK)
- slug (VARCHAR)
- featured (BOOLEAN)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- author_id (FK users, nullable)
- meta (JSON)
- page_content_type_id (FK page_content_types)
- content_status_id (FK content_statuses)

permissions
- id (PK)
- name (VARCHAR)
- description (TEXT)
- category (ENUM: 'system','content','resource','media')
- resource_type (VARCHAR, nullable)
- resource_id (BIGINT, nullable)
- resource_identifier (VARCHAR, nullable)
- auto_created (BOOLEAN)
- guard_name (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

personal_access_tokens
- id (PK, BIGINT)
- tokenable_type (VARCHAR)
- tokenable_id (BIGINT)
- name (TEXT)
- token (VARCHAR)
- abilities (TEXT)
- last_used_at (TIMESTAMP)
- expires_at (TIMESTAMP)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

resource_roles
- id (PK)
- user_id (FK users)
- resource_type (VARCHAR)
- resource_id (BIGINT, nullable)
- resource_identifier (VARCHAR, nullable)
- role_type (VARCHAR)
- permissions (JSON, nullable)
- assigned_at (TIMESTAMP)
- assigned_by (FK users)
- expires_at (TIMESTAMP, nullable)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

role_has_permissions
- permission_id (PK, FK permissions)
- role_id (PK, FK roles)

role_templates
- id (PK)
- name (VARCHAR)
- display_name (VARCHAR)
- description (TEXT)
- category (ENUM: 'content','department','activity','custom')
- permissions (JSON)
- is_active (BOOLEAN)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

roles
- id (PK)
- name (VARCHAR)
- guard_name (VARCHAR)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
- template_id (FK role_templates, nullable)
- resource_type (VARCHAR, nullable)
- resource_id (BIGINT, nullable)
- resource_identifier (VARCHAR, nullable)
- auto_created (BOOLEAN)

sessions
- id (PK, VARCHAR)
- user_id (BIGINT, nullable)
- ip_address (VARCHAR)
- user_agent (TEXT)
- payload (LONGTEXT)
- last_activity (INTEGER)

settings
- id (PK)
- group (VARCHAR)
- key (VARCHAR)
- is_translatable (BOOLEAN)
- value (TEXT, nullable)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

social_media_posts
- id (PK, BIGINT)
- postable_type (VARCHAR)
- postable_id (BIGINT)
- platform (VARCHAR)
- post_id (VARCHAR, nullable)
- status (VARCHAR)
- error_message (TEXT, nullable)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

translations
- id (PK)
- translatable_type (VARCHAR)
- translatable_id (BIGINT)
- field (VARCHAR)
- locale (VARCHAR)
- text_content (TEXT, nullable)
- rich_content (LONGTEXT, nullable)
- content_type (ENUM: 'simple','rich')
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

users
- id (PK)
- email (VARCHAR)
- email_verified_at (TIMESTAMP, nullable)
- password (VARCHAR)
- name (JSON)
- designation (JSON)
- phone (VARCHAR, nullable)
- avatar (VARCHAR, nullable)
- google_id (VARCHAR, nullable)
- is_active (BOOLEAN)
- remember_token (VARCHAR, nullable)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```