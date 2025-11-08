# Activities API Resource Documentation

## Model Overview
The Activities model represents school clubs, organizations, and extracurricular activities with multilingual content support. Activities can have moderators and associated posts, making them mini-communities within the school system.

## Database Fields

### Core Fields
| Field              | Type             | Description                  | Required | Notes                          |
|--------------------|------------------|------------------------------|----------|--------------------------------|
| `id`               | bigint           | Primary key                  | Auto     | Auto-increment                 |
| `slug`             | varchar          | URL-friendly identifier      | Yes      | Unique, lowercase with hyphens |
| `featured`         | tinyint(boolean) | Featured status for homepage | No       | Default: false                 |
| `established_date` | date             | Activity founding date       | No       | Historical information         |
| `meeting_schedule` | varchar          | Regular meeting schedule     | No       | e.g., "Every Tuesday 3PM"      |
| `contact_email`    | varchar          | Activity contact email       | No       | For inquiries                  |
| `contact_phone`    | varchar          | Activity contact phone       | No       | For inquiries                  |
| `created_at`       | timestamp        | Record creation time         | Auto     | Laravel timestamp              |
| `updated_at`       | timestamp        | Last update time             | Auto     | Laravel timestamp              |

### Relationship Fields
| Field               | Type   | Reference           | Required | Notes                                         |
|---------------------|--------|---------------------|----------|-----------------------------------------------|
| `author_id`         | bigint | users.id            | Yes      | Activity creator/main coordinator             |
| `activity_type_id`  | bigint | activity_types.id   | Yes      | Activity category (club/uniform_body/etc)     |
| `content_status_id` | bigint | content_statuses.id | Yes      | Publication status (draft/published/archived) |

### Translation Fields (via translations table)
| Field               | Languages  | Type     | Required | Notes                                        |
|---------------------|------------|----------|----------|----------------------------------------------|
| `title`             | en, dv, ar | text     | Yes (dv) | Activity name                                |
| `description`       | en, dv, ar | longtext | Yes (dv) | Activity description (supports rich content) |
| `short_description` | en, dv, ar | text     | No       | Brief activity summary                       |

### Related Models
- **Author**: User model (belongsTo) - Main coordinator
- **ActivityType**: ActivityType model (belongsTo) - Category classification
- **ContentStatus**: ContentStatus model (belongsTo) - Publication status
- **Moderators**: Users via many-to-many relationship - Activity managers
- **Posts**: ActivityPosts model (hasMany) - Activity-specific posts/updates
- **Media**: Media files via Spatie MediaLibrary (morphMany)

### Pivot Tables
- **activity_moderators**: Links activities to moderator users

## Required Fields for Creation

### API Creation Requirements
```json
{
  "slug": "required|string|max:255|unique:activities,slug|regex:/^[a-z0-9-]+$/",
  "activity_type_id": "required|integer|exists:activity_types,id",
  "titles": {
    "dv": "required|string|max:255"
  },
  "description": {
    "dv": "required|string"
  }
}
```

### Optional Fields
- `titles.en`, `titles.ar` - Additional language titles
- `description.en`, `description.ar` - Additional language descriptions
- `short_description` - Activity summary in multiple languages
- `featured` - Featured flag (defaults to false)
- `established_date` - Activity founding date
- `meeting_schedule` - Regular meeting information
- `contact_email` - Contact email for the activity
- `contact_phone` - Contact phone for the activity
- `status` - Content status (defaults to 'draft')
- `moderators` - Array of user IDs to assign as moderators
- `media` - Array of media IDs for activity images

## API Response Formats

### Public API Response (Unauthenticated Users)
Returns single localized content based on Accept-Language header or `?language=` parameter.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "robotics-club",
    "title": "ރޯބޮޓިކްސް ކުލަބް",
    "description": "ޓެކްނޮލޮޖީ އަދި ރޯބޮޓިކްސް ކުލަބްގެ ތަފްސީލު...",
    "short_description": "ޓެކްނޮލޮޖީ އަދި ރޯބޮޓިކްސް ދަސްކުރުމުގެ ކުލަބް",
    "featured": true,
    "established_date": "2020-09-01",
    "meeting_schedule": "Every Friday 2:30 PM",
    "contact_email": "robotics@school.mv",
    "contact_phone": "+960 123-4567",
    "status": "published",
    "activity_type": {
      "id": 1,
      "name": "club",
      "display_name": "ކުލަބް"
    },
    "author": {
      "id": 3,
      "name": "Technology Coordinator", 
      "designation": "IT Teacher"
    },
    "moderators_count": 3,
    "posts_count": 15,
    "recent_posts": [
      {
        "id": 1,
        "title": "Latest Project Update",
        "excerpt": "Our latest robotics project progress...",
        "created_at": "2025-09-10T14:00:00.000000Z"
      }
    ],
    "media": [
      {
        "id": 3,
        "url": "https://example.com/media/robotics-club-logo.jpg",
        "type": "image",
        "collection": "featured"
      }
    ],
    "created_at": "2025-01-15T10:00:00.000000Z",
    "updated_at": "2025-09-12T16:20:00.000000Z"
  }
}
```

### Admin API Response (Authenticated Users with Permissions)
Returns full multilingual objects and detailed management information.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "robotics-club",
    "titles": {
      "en": "Robotics Club",
      "dv": "ރޯބޮޓިކްސް ކުލަބް",
      "ar": null
    },
    "description": {
      "en": "Technology and robotics learning club for students...",
      "dv": "ޓެކްނޮލޮޖީ އަދި ރޯބޮޓިކްސް ކުލަބްގެ ތަފްސީލު...",
      "ar": null
    },
    "short_description": {
      "en": "Technology and robotics learning club",
      "dv": "ޓެކްނޮލޮޖީ އަދި ރޯބޮޓިކްސް ދަސްކުރުމުގެ ކުލަބް",
      "ar": null
    },
    "featured": true,
    "established_date": "2020-09-01",
    "meeting_schedule": "Every Friday 2:30 PM",
    "contact_email": "robotics@school.mv", 
    "contact_phone": "+960 123-4567",
    "status": "published",
    "activity_type": {
      "id": 1,
      "name": "club",
      "display_name_en": "Club",
      "display_name_dv": "ކުލަބް",
      "display_name_ar": "نادي"
    },
    "author": {
      "id": 3,
      "name": "Technology Coordinator",
      "designation": "IT Teacher"
    },
    "moderators": [
      {
        "id": 5,
        "name": "Assistant Coordinator",
        "email": "assistant@school.mv",
        "designation": "Computer Science Teacher"
      },
      {
        "id": 7,
        "name": "Student Leader",
        "email": "student.leader@school.mv", 
        "designation": "Grade 12 Student"
      }
    ],
    "posts_count": 15,
    "recent_posts": [
      {
        "id": 1,
        "title": "Latest Project Update",
        "excerpt": "Our latest robotics project progress...",
        "created_at": "2025-09-10T14:00:00.000000Z"
      },
      {
        "id": 2,
        "title": "Meeting Announcement",
        "excerpt": "Next meeting scheduled for...",
        "created_at": "2025-09-08T10:00:00.000000Z"
      }
    ],
    "media": [
      {
        "id": 3,
        "url": "https://example.com/media/robotics-club-logo.jpg",
        "type": "image",
        "collection": "featured"
      }
    ],
    "created_at": "2025-01-15T10:00:00.000000Z",
    "updated_at": "2025-09-12T16:20:00.000000Z"
  }
}
```

## Field Notes

### Activity Classification
- **activity_type_id**: Links to `activity_types` lookup table
- **Common Types**: `club`, `uniform_body`, `sports_team`, `academic_society`
- **Multilingual**: Type display names available in all languages
- **Filtering**: API supports filtering by activity type

### Moderator System
- **Many-to-Many**: Activities can have multiple moderators
- **Permissions**: Moderators can manage activity posts and content
- **Public vs Admin**: Public API shows count, Admin API shows full moderator details
- **Management**: Add/remove moderators through dedicated endpoints

### Activity Posts
- **Nested Content**: Activities can have associated posts/updates
- **Recent Posts**: API returns latest posts for activity overview
- **Separate Endpoints**: Full post management through `/activities/{id}/posts` endpoints
- **Post Types**: Different types via `activity_post_types` lookup table

### Contact Information
- **Optional Fields**: Email and phone for activity inquiries
- **Public Display**: Shown on public activity pages for student contact
- **Management**: Moderators can update contact information

### Scheduling Information
- **meeting_schedule**: Free-text field for meeting times
- **established_date**: Historical information for activity timeline
- **Flexibility**: Accommodates different meeting patterns and schedules

### Media Collections
- **Featured**: Main activity logo/image
- **Gallery**: Additional photos from activity events
- **Posts**: Activity posts can also have their own media

### Authorization
- **View**: Public for published activities
- **Create**: Requires activity creation permissions
- **Update**: Activity authors and moderators can update
- **Moderate**: Moderators can manage posts and basic info
- **Admin**: Full management capabilities for all activities