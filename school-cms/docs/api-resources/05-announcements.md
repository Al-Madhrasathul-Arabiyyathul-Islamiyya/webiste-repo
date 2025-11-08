# Announcements API Resource Documentation

## Model Overview
The Announcements model represents school announcements, notices, and urgent communications with multilingual content support. Announcements can be prioritized, targeted to specific audiences, and can require acknowledgment from users.

## Database Fields

### Core Fields
| Field                     | Type             | Description                  | Required | Notes                                |
|---------------------------|------------------|------------------------------|----------|--------------------------------------|
| `id`                      | bigint           | Primary key                  | Auto     | Auto-increment                       |
| `slug`                    | varchar          | URL-friendly identifier      | Yes      | Unique, lowercase with hyphens       |
| `featured`                | tinyint(boolean) | Featured status for homepage | No       | Default: false                       |
| `sticky`                  | tinyint(boolean) | Pin to top of listings       | No       | Default: false                       |
| `published_at`            | datetime         | Publication timestamp        | No       | Set when status changes to published |
| `expires_at`              | datetime         | Expiration date/time         | No       | When announcement becomes inactive   |
| `requires_acknowledgment` | tinyint(boolean) | Requires user acknowledgment | No       | Default: false                       |
| `view_count`              | int              | View counter                 | No       | Default: 0                           |
| `acknowledgment_count`    | int              | Acknowledgment counter       | No       | Default: 0                           |
| `created_at`              | timestamp        | Record creation time         | Auto     | Laravel timestamp                    |
| `updated_at`              | timestamp        | Last update time             | Auto     | Laravel timestamp                    |

### Relationship Fields
| Field                      | Type   | Reference                  | Required | Notes                                           |
|----------------------------|--------|----------------------------|----------|-------------------------------------------------|
| `author_id`                | bigint | users.id                   | Yes      | Announcement author                             |
| `announcement_priority_id` | bigint | announcement_priorities.id | Yes      | Priority level (low/medium/high/urgent)         |
| `announcement_type_id`     | bigint | announcement_types.id      | Yes      | Announcement category                           |
| `audience_type_id`         | bigint | audience_types.id          | Yes      | Target audience (students/parents/staff/public) |
| `content_status_id`        | bigint | content_statuses.id        | Yes      | Publication status (draft/published/archived)   |

### Translation Fields (via translations table)
| Field     | Languages  | Type     | Required | Notes                                     |
|-----------|------------|----------|----------|-------------------------------------------|
| `title`   | en, dv, ar | text     | Yes (dv) | Announcement title                        |
| `content` | en, dv, ar | longtext | Yes (dv) | Announcement body (supports rich content) |

### Related Models
- **Author**: User model (belongsTo) - Announcement creator
- **Priority**: AnnouncementPriority model (belongsTo) - Priority classification
- **Type**: AnnouncementType model (belongsTo) - Category classification
- **Audience**: AudienceType model (belongsTo) - Target audience
- **ContentStatus**: ContentStatus model (belongsTo) - Publication status
- **Media**: Media files via Spatie MediaLibrary (morphMany)

## Required Fields for Creation

### API Creation Requirements
```json
{
  "slug": "required|string|max:255|unique:announcements,slug|regex:/^[a-z0-9-]+$/",
  "announcement_priority_id": "required|integer|exists:announcement_priorities,id",
  "announcement_type_id": "required|integer|exists:announcement_types,id", 
  "audience_type_id": "required|integer|exists:audience_types,id",
  "titles": {
    "dv": "required|string|max:255"
  },
  "content": {
    "dv": "required|string"
  }
}
```

### Optional Fields
- `titles.en`, `titles.ar` - Additional language titles
- `content.en`, `content.ar` - Additional language content
- `featured` - Featured flag (defaults to false)
- `sticky` - Pin to top flag (defaults to false)
- `requires_acknowledgment` - Acknowledgment requirement (defaults to false)
- `expires_at` - Expiration date/time
- `status` - Content status (defaults to 'draft')
- `media` - Array of media IDs for announcement attachments

## API Response Formats

### Public API Response (Unauthenticated Users)
Returns single localized content based on Accept-Language header or `?language=` parameter.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "covid-safety-measures",
    "title": "ކޮވިޑް އަދި ހިފާސާރައްކާތެރުން",
    "content": "ކޮވިޑް ބަލިގަތުމަށް ނެގެފައިވާ ފިޔަވަޅުތަކުގެ ތަފްސީލު...",
    "featured": true,
    "sticky": true,
    "published_at": "2025-09-10T08:00:00.000000Z",
    "expires_at": "2025-12-31T23:59:59.000000Z",
    "requires_acknowledgment": true,
    "view_count": 1250,
    "acknowledgment_count": 850,
    "is_expired": false,
    "is_pinned": true,
    "priority": {
      "id": 3,
      "name": "high",
      "display_name": "މުހިންމު"
    },
    "type": {
      "id": 2,
      "name": "health_safety",
      "display_name": "ޞިއްހަތާއި ރައްކާތެރުން"
    },
    "audience": {
      "id": 4,
      "name": "all",
      "display_name": "ހުރިހާ މީހުން"
    },
    "author": {
      "id": 1,
      "name": "School Administrator",
      "designation": "Principal"
    },
    "media": [
      {
        "id": 6,
        "url": "https://example.com/media/covid-guidelines.pdf",
        "type": "document",
        "collection": "attachments"
      }
    ],
    "created_at": "2025-09-10T07:30:00.000000Z",
    "updated_at": "2025-09-10T08:00:00.000000Z"
  }
}
```

### Admin API Response (Authenticated Users with Permissions)
Returns full multilingual objects and administrative details.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "covid-safety-measures",
    "titles": {
      "en": "COVID Safety Measures",
      "dv": "ކޮވިޑް އަދި ހިފާސާރައްކާތެރުން",
      "ar": "إجراءات السلامة من كوفيد"
    },
    "content": {
      "en": "Detailed information about COVID safety measures...",
      "dv": "ކޮވިޑް ބަލިގަތުމަށް ނެގެފައިވާ ފިޔަވަޅުތަކުގެ ތަފްސީލު...",
      "ar": "معلومات مفصلة حول إجراءات السلامة من كوفيد..."
    },
    "featured": true,
    "sticky": true,
    "published_at": "2025-09-10T08:00:00.000000Z",
    "expires_at": "2025-12-31T23:59:59.000000Z",
    "requires_acknowledgment": true,
    "view_count": 1250,
    "acknowledgment_count": 850,
    "is_expired": false,
    "is_pinned": true,
    "priority": {
      "id": 3,
      "name": "high",
      "display_name_en": "High",
      "display_name_dv": "މުހިންމު",
      "display_name_ar": "عالي"
    },
    "type": {
      "id": 2,
      "name": "health_safety",
      "display_name_en": "Health & Safety",
      "display_name_dv": "ޞިއްހަތާއި ރައްކާތެރުން",
      "display_name_ar": "الصحة والسلامة"
    },
    "audience": {
      "id": 4,
      "name": "all",
      "display_name_en": "All",
      "display_name_dv": "ހުރިހާ މީހުން",
      "display_name_ar": "الجميع"
    },
    "author": {
      "id": 1,
      "name": "School Administrator",
      "designation": "Principal"
    },
    "media": [
      {
        "id": 6,
        "url": "https://example.com/media/covid-guidelines.pdf",
        "type": "document",
        "collection": "attachments"
      }
    ],
    "created_at": "2025-09-10T07:30:00.000000Z",
    "updated_at": "2025-09-10T08:00:00.000000Z"
  }
}
```

## Field Notes

### Priority System
- **Reference**: Links to `announcement_priorities` lookup table
- **Levels**: `low`, `medium`, `high`, `urgent`
- **Visual Indicators**: Different colors/icons based on priority
- **Sorting**: High priority announcements shown first
- **Notifications**: Urgent announcements may trigger immediate notifications

### Announcement Types
- **Reference**: Links to `announcement_types` lookup table  
- **Common Types**:
  - `academic` - Academic schedules, exams, results
  - `administrative` - Policy changes, procedures
  - `health_safety` - Health protocols, safety measures
  - `events` - Special events, celebrations
  - `emergency` - Emergency notifications
- **Filtering**: Users can filter by announcement type
- **Icons**: Each type can have associated icons

### Target Audience
- **Reference**: Links to `audience_types` lookup table
- **Audience Types**:
  - `students` - Student body
  - `parents` - Parent community
  - `staff` - School staff members
  - `public` - General public
  - `all` - All audiences
- **Targeted Delivery**: Notifications can be sent to specific audiences
- **Permissions**: Some announcements may be audience-restricted

### Time Management
- **published_at**: When announcement becomes active
- **expires_at**: When announcement becomes inactive/hidden
- **is_expired**: Computed field based on current time vs expires_at
- **Automatic Cleanup**: Expired announcements can be auto-archived

### Engagement Features
- **sticky**: Pin important announcements to top of lists
- **is_pinned**: Computed field for UI display
- **view_count**: Track announcement visibility
- **acknowledgment_count**: Track user confirmations
- **requires_acknowledgment**: Force user confirmation for critical announcements

### Media Attachments
- **Collections**: `attachments` for related documents/files
- **Document Support**: PDFs, forms, guidelines
- **Image Support**: Infographics, notices, posters
- **Download Tracking**: Can track attachment downloads

### Status and Lifecycle
- **Draft**: Being prepared, not visible to public
- **Published**: Active and visible to target audience
- **Archived**: No longer active but preserved for history
- **Expiration**: Automatic transition based on expires_at

### Filtering and Sorting
- **Priority**: Sort by priority level
- **Type**: Filter by announcement type
- **Audience**: Filter by target audience
- **Date Range**: Filter by publication or expiration dates
- **Status**: Active, expired, draft announcements

### Authorization
- **View**: Public access for published announcements (audience-based)
- **Create**: Requires announcement creation permissions
- **Update/Delete**: Authors and administrators can manage
- **Priority Control**: High/urgent priorities may require special permissions
- **Audience Targeting**: Permissions may restrict audience selection