# Galleries API Resource Documentation

## Model Overview
The Galleries model represents photo galleries and media collections for events, activities, and general school life. It supports multilingual descriptions and professional media management with categorization.

## Database Fields

### Core Fields
| Field            | Type             | Description                  | Required | Notes                                |
|------------------|------------------|------------------------------|----------|--------------------------------------|
| `id`             | bigint           | Primary key                  | Auto     | Auto-increment                       |
| `slug`           | varchar          | URL-friendly identifier      | Yes      | Unique, lowercase with hyphens       |
| `featured`       | tinyint(boolean) | Featured status for homepage | No       | Default: false                       |
| `published_at`   | datetime         | Publication timestamp        | No       | Set when status changes to published |
| `event_date`     | datetime         | Date when photos were taken  | No       | Event/activity date                  |
| `location`       | varchar          | Photo location/venue         | No       | Where photos were taken              |
| `photographer`   | varchar          | Photographer name/credit     | No       | Photo attribution                    |
| `total_photos`   | int              | Total number of photos       | No       | Calculated field                     |
| `view_count`     | int              | Gallery view counter         | No       | Default: 0                           |
| `download_count` | int              | Photo download counter       | No       | Default: 0                           |
| `created_at`     | timestamp        | Record creation time         | Auto     | Laravel timestamp                    |
| `updated_at`     | timestamp        | Last update time             | Auto     | Laravel timestamp                    |

### Relationship Fields
| Field                 | Type   | Reference             | Required | Notes                                         |
|-----------------------|--------|-----------------------|----------|-----------------------------------------------|
| `author_id`           | bigint | users.id              | Yes      | Gallery creator/uploader                      |
| `gallery_category_id` | bigint | gallery_categories.id | Yes      | Gallery category                              |
| `content_status_id`   | bigint | content_statuses.id   | Yes      | Publication status (draft/published/archived) |

### Translation Fields (via translations table)
| Field         | Languages  | Type     | Required | Notes                                       |
|---------------|------------|----------|----------|---------------------------------------------|
| `title`       | en, dv, ar | text     | Yes (dv) | Gallery title                               |
| `description` | en, dv, ar | longtext | No       | Gallery description (supports rich content) |

### Related Models
- **Author**: User model (belongsTo) - Gallery creator
- **Category**: GalleryCategory model (belongsTo) - Gallery classification
- **ContentStatus**: ContentStatus model (belongsTo) - Publication status
- **Media**: Media files via Spatie MediaLibrary (morphMany) - Photo collection

## Required Fields for Creation

### API Creation Requirements
```json
{
  "slug": "required|string|max:255|unique:galleries,slug|regex:/^[a-z0-9-]+$/",
  "gallery_category_id": "required|integer|exists:gallery_categories,id",
  "titles": {
    "dv": "required|string|max:255"
  },
  "media": "required|array|min:1"
}
```

### Optional Fields
- `titles.en`, `titles.ar` - Additional language titles
- `description.en`, `description.dv`, `description.ar` - Gallery descriptions
- `featured` - Featured flag (defaults to false)
- `event_date` - When photos were taken
- `location` - Photo location
- `photographer` - Photo attribution
- `status` - Content status (defaults to 'draft')

## API Response Formats

### Public API Response (Unauthenticated Users)
Returns single localized content based on Accept-Language header or `?language=` parameter.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "sports-day-2025",
    "title": "2025 ކުޅިވަރު ދުވަސް",
    "description": "2025 ވަނަ އަހަރުގެ ވާރުޞިކު ކުޅިވަރު ދުވަހުގެ ފޮޓޯތައް",
    "featured": true,
    "published_at": "2025-03-15T16:00:00.000000Z",
    "event_date": "2025-03-15T08:00:00.000000Z",
    "location": "School Sports Ground",
    "photographer": "Ahmed Ali",
    "total_photos": 85,
    "view_count": 2500,
    "download_count": 150,
    "category": {
      "id": 2,
      "name": "sports",
      "display_name": "ކުޅިވަރު"
    },
    "author": {
      "id": 6,
      "name": "Media Coordinator",
      "designation": "Communications Officer"
    },
    "media": [
      {
        "id": 10,
        "url": "https://example.com/media/sports-day-cover.jpg",
        "thumbnail_url": "https://example.com/media/thumbs/sports-day-cover.jpg",
        "type": "image",
        "collection": "featured",
        "caption": "Opening ceremony"
      },
      {
        "id": 11,
        "url": "https://example.com/media/sports-day-race.jpg",
        "thumbnail_url": "https://example.com/media/thumbs/sports-day-race.jpg",
        "type": "image", 
        "collection": "gallery",
        "caption": "100m race"
      }
    ],
    "media_count": 85,
    "created_at": "2025-03-15T15:30:00.000000Z",
    "updated_at": "2025-03-15T16:00:00.000000Z"
  }
}
```

### Admin API Response (Authenticated Users with Permissions)
Returns full multilingual objects and management details.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "sports-day-2025",
    "titles": {
      "en": "Sports Day 2025",
      "dv": "2025 ކުޅިވަރު ދުވަސް",
      "ar": "يوم الرياضة 2025"
    },
    "description": {
      "en": "Photos from the annual sports day 2025 event",
      "dv": "2025 ވަނަ އަހަރުގެ ވާރުޞިކު ކުޅިވަރު ދުވަހުގެ ފޮޓޯތައް",
      "ar": "صور من فعالية يوم الرياضة السنوي 2025"
    },
    "featured": true,
    "published_at": "2025-03-15T16:00:00.000000Z",
    "event_date": "2025-03-15T08:00:00.000000Z",
    "location": "School Sports Ground",
    "photographer": "Ahmed Ali",
    "total_photos": 85,
    "view_count": 2500,
    "download_count": 150,
    "category": {
      "id": 2,
      "name": "sports",
      "display_name_en": "Sports",
      "display_name_dv": "ކުޅިވަރު",
      "display_name_ar": "الرياضة"
    },
    "author": {
      "id": 6,
      "name": "Media Coordinator", 
      "designation": "Communications Officer"
    },
    "media": [
      {
        "id": 10,
        "url": "https://example.com/media/sports-day-cover.jpg",
        "thumbnail_url": "https://example.com/media/thumbs/sports-day-cover.jpg",
        "medium_url": "https://example.com/media/medium/sports-day-cover.jpg",
        "type": "image",
        "collection": "featured",
        "caption": {
          "en": "Opening ceremony",
          "dv": "ހަމަޖެހިދާނެ ރަސްމ",
          "ar": "حفل الافتتاح"
        },
        "file_size": 2048576,
        "dimensions": "1920x1080",
        "created_at": "2025-03-15T15:45:00.000000Z"
      }
    ],
    "media_count": 85,
    "upload_stats": {
      "total_size": "125.5 MB",
      "image_formats": ["jpg", "png"],
      "largest_image": "5.2 MB"
    },
    "created_at": "2025-03-15T15:30:00.000000Z",
    "updated_at": "2025-03-15T16:00:00.000000Z"
  }
}
```

## Field Notes

### Gallery Categories
- **Reference**: Links to `gallery_categories` lookup table
- **Common Types**:
  - `events` - Event photography
  - `sports` - Sports activities and competitions
  - `academic` - Academic events, ceremonies
  - `cultural` - Cultural programs, celebrations
  - `facilities` - School infrastructure, classrooms
  - `activities` - Club activities, projects
- **Filtering**: Users can browse galleries by category
- **Organization**: Helps organize large numbers of galleries

### Photo Metadata
- **event_date**: When photos were actually taken (vs published_at)
- **location**: Where the photos were taken
- **photographer**: Attribution and credit information
- **total_photos**: Automatically calculated from media count
- **Usage Statistics**: View and download counters for analytics

### Media Management
- **Professional Library**: Uses Spatie MediaLibrary for advanced features
- **Collections**: 
  - `featured` - Cover/thumbnail image for gallery
  - `gallery` - Main photo collection
- **Image Conversions**: Automatic thumbnail and medium-size generation
- **Captions**: Multilingual photo captions/descriptions
- **File Info**: Size, dimensions, format information for admin

### Gallery Display
- **Thumbnail Grid**: Featured image + sample photos for gallery preview
- **Lightbox Support**: Full-size photo viewing with navigation
- **Lazy Loading**: Efficient loading for galleries with many photos
- **Download Options**: Individual photo or bulk gallery downloads
- **Social Sharing**: Share individual photos or entire galleries

### Photo Attribution
- **Photographer Credit**: Optional photographer name/attribution
- **Copyright Info**: Can be extended with copyright/usage information
- **Release Forms**: Can track photo permissions (future enhancement)
- **Professional Shoots**: Support for external photographer credits

### Statistics and Analytics
- **View Tracking**: Gallery popularity metrics
- **Download Tracking**: Photo download statistics
- **Popular Photos**: Most viewed/downloaded images
- **Usage Reports**: Analytics for content performance

### Search and Discovery
- **Tag Support**: Can be extended with photo tagging
- **Date Range**: Browse galleries by event date
- **Location Search**: Find galleries by location
- **Text Search**: Search gallery titles and descriptions

### Batch Operations
- **Bulk Upload**: Upload multiple photos at once
- **Batch Editing**: Update multiple photo captions/metadata
- **Organization**: Move photos between galleries
- **Bulk Download**: Download entire galleries as ZIP files

### Authorization
- **View**: Public access for published galleries
- **Upload**: Requires gallery creation permissions
- **Edit**: Authors and media managers can update
- **Download**: May have different permissions for download access
- **Delete**: Careful permissions for photo deletion (permanent loss)