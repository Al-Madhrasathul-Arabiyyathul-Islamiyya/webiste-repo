# Events API Resource Documentation

## Model Overview
The Events model represents school events with multilingual content support, scheduling information, and featured content capabilities. It uses the HasTranslations trait for content localization.

## Database Fields

### Core Fields
| Field          | Type             | Description                  | Required | Notes                                |
|----------------|------------------|------------------------------|----------|--------------------------------------|
| `id`           | bigint           | Primary key                  | Auto     | Auto-increment                       |
| `slug`         | varchar          | URL-friendly identifier      | Yes      | Unique, lowercase with hyphens       |
| `is_featured`  | tinyint(boolean) | Featured status for homepage | No       | Default: false                       |
| `event_start`  | datetime         | Event start date/time        | Yes      | Event timing                         |
| `event_end`    | datetime         | Event end date/time          | No       | Can be null for single-point events  |
| `venue`        | varchar          | Event location/venue         | No       | Physical or virtual location         |
| `is_all_day`   | tinyint(boolean) | All-day event flag           | No       | Default: false                       |
| `published_at` | datetime         | Publication timestamp        | No       | Set when status changes to published |
| `meta`         | longtext(JSON)   | Additional metadata          | No       | JSON object for extra data           |
| `created_at`   | timestamp        | Record creation time         | Auto     | Laravel timestamp                    |
| `updated_at`   | timestamp        | Last update time             | Auto     | Laravel timestamp                    |

### Relationship Fields
| Field               | Type   | Reference           | Required | Notes                                               |
|---------------------|--------|---------------------|----------|-----------------------------------------------------|
| `author_id`         | bigint | users.id            | Yes      | Event organizer/creator                             |
| `event_status_id`   | bigint | event_statuses.id   | Yes      | Event status (upcoming/ongoing/completed/cancelled) |
| `content_status_id` | bigint | content_statuses.id | Yes      | Publication status (draft/published/archived)       |

### Translation Fields (via translations table)
| Field               | Languages  | Type     | Required | Notes                                     |
|---------------------|------------|----------|----------|-------------------------------------------|
| `title`             | en, dv, ar | text     | Yes (dv) | Event name/title                          |
| `description`       | en, dv, ar | longtext | Yes (dv) | Event description (supports rich content) |
| `short_description` | en, dv, ar | text     | No       | Event summary/excerpt                     |

### Related Models
- **Organizer**: User model (belongsTo) - Event organizer
- **EventStatus**: EventStatus model (belongsTo) - Event lifecycle status  
- **ContentStatus**: ContentStatus model (belongsTo) - Publication status
- **Media**: Media files via Spatie MediaLibrary (morphMany)

## Required Fields for Creation

### API Creation Requirements
```json
{
  "slug": "required|string|max:255|unique:events,slug|regex:/^[a-z0-9-]+$/",
  "event_status_id": "required|integer|exists:event_statuses,id",
  "event_start": "required|date|after:now",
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
- `short_description` - Event summary in multiple languages
- `event_end` - Event end time (for duration events)
- `venue` - Event location
- `is_all_day` - All-day event flag
- `is_featured` - Featured flag (defaults to false)
- `status` - Content status (defaults to 'draft')
- `media` - Array of media IDs for event images


### NOTES
- Same with News for language handling. (No need to enforce a particular language as required.)

## API Response Formats

### Public API Response (Unauthenticated Users)
Returns single localized content based on Accept-Language header or `?language=` parameter.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "annual-sports-day",
    "title": "ވާރުޞިކު ކުޅިވަރު ދުވަސް",
    "description": "މަދަރުސާގެ ވާރުޞިކު ކުޅިވަރު ދުވަހުގެ ތަފްސީލު...",
    "short_description": "މަދަރުސާގެ ވާރުޞިކު ކުޅިވަރު ދުވަސް",
    "is_featured": true,
    "event_start": "2025-10-15T08:00:00.000000Z",
    "event_end": "2025-10-15T17:00:00.000000Z", 
    "venue": "School Sports Ground",
    "is_all_day": false,
    "status": "published",
    "published_at": "2025-09-10T12:00:00.000000Z",
    "event_status": {
      "id": 1,
      "name": "upcoming", 
      "display_name": "އުނި އިރު"
    },
    "organizer": {
      "id": 2,
      "name": "Sports Coordinator",
      "designation": "PE Teacher"
    },
    "media": [
      {
        "id": 2,
        "url": "https://example.com/media/sports-day-poster.jpg",
        "type": "image",
        "collection": "featured"
      }
    ],
    "created_at": "2025-09-10T10:00:00.000000Z",
    "updated_at": "2025-09-12T14:30:00.000000Z"
  }
}
```

### Admin API Response (Authenticated Users with Permissions)
Returns full multilingual objects for content management.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "annual-sports-day",
    "titles": {
      "en": "Annual Sports Day",
      "dv": "ވާރުޞިކު ކުޅިވަރު ދުވަސް",
      "ar": null
    },
    "description": {
      "en": "Annual sports day event with various competitions...", 
      "dv": "މަދަރުސާގެ ވާރުޞިކު ކުޅިވަރު ދުވަހުގެ ތަފްސީލު...",
      "ar": null
    },
    "short_description": {
      "en": "Annual school sports day",
      "dv": "މަދަރުސާގެ ވާރުޞިކު ކުޅިވަރު ދުވަސް", 
      "ar": null
    },
    "is_featured": true,
    "event_start": "2025-10-15T08:00:00.000000Z",
    "event_end": "2025-10-15T17:00:00.000000Z",
    "venue": "School Sports Ground", 
    "is_all_day": false,
    "status": "published",
    "published_at": "2025-09-10T12:00:00.000000Z",
    "event_status": {
      "id": 1,
      "name": "upcoming",
      "display_name_en": "Upcoming",
      "display_name_dv": "އުނި އިރު", 
      "display_name_ar": "قادم"
    },
    "organizer": {
      "id": 2,
      "name": "Sports Coordinator",
      "designation": "PE Teacher"
    },
    "media": [
      {
        "id": 2,
        "url": "https://example.com/media/sports-day-poster.jpg",
        "type": "image", 
        "collection": "featured"
      }
    ],
    "meta": {
      "capacity": 500,
      "registration_required": true,
      "contact_email": "sports@school.mv"
    },
    "created_at": "2025-09-10T10:00:00.000000Z",
    "updated_at": "2025-09-12T14:30:00.000000Z"
  }
}
```

## Field Notes

### Event Timing
- **event_start**: Required for all events
- **event_end**: Optional - can be null for single-point events
- **is_all_day**: Boolean flag for all-day events
- **Timezone**: All times stored in UTC, converted based on user locale

### Event Status
- **Reference**: Links to `event_statuses` lookup table
- **Common Values**: `upcoming`, `ongoing`, `completed`, `cancelled`
- **Public Filtering**: Typically filter by status for different views
- **Automatic Status**: Can be updated based on current date vs event dates

### Venue Information
- **Type**: Simple text field for location
- **Usage**: Can contain physical addresses or virtual meeting links
- **Localization**: Consider translating venue names in multilingual content

### Featured Events
- **Homepage Display**: Featured events shown prominently
- **Carousel**: Used in homepage event carousel with media
- **Filtering**: API supports filtering by featured status

### Media Handling
- **Collections**: `featured` (main event image), `gallery` (additional photos)
- **Usage**: Event posters, promotional images, venue photos
- **Conversions**: Automatic resizing for different display contexts

### Meta Information
- **JSON Field**: Flexible storage for additional event data
- **Common Uses**: Registration info, capacity limits, special requirements
- **Admin Management**: Full access to meta fields for event organization

### Authorization
- **View**: Public for published events, policy-based for unpublished
- **Create/Update/Delete**: Requires event management permissions
- **Organization**: Event organizers can manage their events, admins can manage all