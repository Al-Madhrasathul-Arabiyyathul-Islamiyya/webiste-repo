# News API Resource Documentation

## Model Overview
The News model represents news articles with multilingual content support. It uses the HasTranslations trait for content localization and has a normalized database structure with lookup table relationships.

## Database Fields

### Core Fields
| Field          | Type             | Description                  | Required | Notes                                |
|----------------|------------------|------------------------------|----------|--------------------------------------|
| `id`           | bigint           | Primary key                  | Auto     | Auto-increment                       |
| `slug`         | varchar          | URL-friendly identifier      | Yes      | Unique, lowercase with hyphens       |
| `featured`     | tinyint(boolean) | Featured status for homepage | No       | Default: false                       |
| `published_at` | datetime         | Publication timestamp        | No       | Set when status changes to published |
| `view_count`   | int              | Page view counter            | No       | Default: 0                           |
| `share_count`  | int              | Social share counter         | No       | Default: 0                           |
| `tags`         | longtext(JSON)   | Article tags/keywords        | No       | JSON array                           |
| `created_at`   | timestamp        | Record creation time         | Auto     | Laravel timestamp                    |
| `updated_at`   | timestamp        | Last update time             | Auto     | Laravel timestamp                    |

### Relationship Fields
| Field               | Type   | Reference           | Required | Notes                                         |
|---------------------|--------|---------------------|----------|-----------------------------------------------|
| `author_id`         | bigint | users.id            | Yes      | Article author                                |
| `news_category_id`  | bigint | news_categories.id  | Yes      | Article category                              |
| `content_status_id` | bigint | content_statuses.id | Yes      | Publication status (draft/published/archived) |

### Translation Fields (via translations table)
| Field               | Languages  | Type     | Required | Notes                                     |
|---------------------|------------|----------|----------|-------------------------------------------|
| `title`             | en, dv, ar | text     | Yes (dv) | Article headline                          |
| `content`           | en, dv, ar | longtext | Yes (dv) | Main article body (supports rich content) |
| `short_description` | en, dv, ar | text     | Yes (dv) | Article summary/excerpt                   |

### Related Models
- **Author**: User model (belongsTo)
- **Category**: NewsCategory model (belongsTo) 
- **Status**: ContentStatus model (belongsTo)
- **Media**: Media files via Spatie MediaLibrary (morphMany)
- **Keywords**: SEO keywords (morphMany)
- **Meta**: SEO metadata (morphMany)

## Required Fields for Creation

### API Creation Requirements
```json
{
  "slug": "required|string|max:255|unique:news,slug|regex:/^[a-z0-9-]+$/",
  "news_category_id": "required|integer|exists:news_categories,id",
  "titles": {
    "dv": "required|string|max:255"
  },
  "contents": {
    "dv": "required|string"
  },
  "short_description": {
    "dv": "required|string"
  }
}
```

### Optional Fields
- `titles.en`, `titles.ar` - Additional language titles
- `contents.en`, `contents.ar` - Additional language content
- `short_description.en`, `short_description.ar` - Additional language excerpts
- `status` - Content status (defaults to 'draft')
- `featured` - Featured flag (defaults to false)
- `media` - Array of media IDs
- `keywords` - Array of SEO keywords
- `meta` - SEO metadata object

## API Response Formats

### Public API Response (Unauthenticated Users)
Returns single localized content based on Accept-Language header or `?language=` parameter.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "sample-news-article",
    "title": "ޚަބަރުގެ ނަން",
    "content": "ޚަބަރުގެ ތަފްސީލު...",
    "short_description": "ޚަބަރުގެ ކުރު ތަޢާރަފް",
    "featured": false,
    "status": "published",
    "published_at": "2025-09-12T10:30:00.000000Z",
    "view_count": 150,
    "category": {
      "id": 1,
      "name": "general",
      "display_name": "ޢާންމު"
    },
    "author": {
      "id": 4,
      "name": "Content Author",
      "designation": "Content Writer"
    },
    "media": [
      {
        "id": 1,
        "url": "https://example.com/media/featured-image.jpg",
        "type": "image",
        "collection": "featured"
      }
    ],
    "keywords": ["education", "school", "news"],
    "meta": {
      "og_image": null,
      "meta_description": "ޚަބަރުގެ ކުރު ތަޢާރަފް"
    },
    "created_at": "2025-09-12T09:00:00.000000Z",
    "updated_at": "2025-09-12T10:30:00.000000Z"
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
    "slug": "sample-news-article",
    "titles": {
      "en": "Sample News Article",
      "dv": "ޚަބަރުގެ ނަން",
      "ar": null
    },
    "contents": {
      "en": "This is the article content...",
      "dv": "ޚަބަރުގެ ތަފްސީލު...",
      "ar": null
    },
    "short_description": {
      "en": "Brief article summary",
      "dv": "ޚަބަރުގެ ކުރު ތަޢާރަފް", 
      "ar": null
    },
    "featured": false,
    "status": "published",
    "published_at": "2025-09-12T10:30:00.000000Z",
    "view_count": 150,
    "category": {
      "id": 1,
      "name": "general",
      "display_name_en": "General",
      "display_name_dv": "ޢާންމު",
      "display_name_ar": "عام"
    },
    "author": {
      "id": 4,
      "name": "Content Author",
      "designation": "Content Writer"
    },
    "media": [
      {
        "id": 1,
        "url": "https://example.com/media/featured-image.jpg",
        "type": "image",
        "collection": "featured"
      }
    ],
    "keywords": ["education", "school", "news"],
    "meta": {
      "og_image": null,
      "meta_description": "Brief article summary"
    },
    "created_at": "2025-09-12T09:00:00.000000Z",
    "updated_at": "2025-09-12T10:30:00.000000Z"
  }
}
```

## Field Notes

### Multilingual Fields
- **From Translations Table**: `title`, `content`, `short_description`
- **Public API**: Returns localized single values
- **Admin API**: Returns full translation objects with all languages
- **Fallback Logic**: dv → en → any available translation

### Category Information
- **Public API**: Returns `display_name` in requested language
- **Admin API**: Returns all `display_name_*` fields for management
- **Reference**: Links to `news_categories` lookup table

### Media Handling
- Uses Spatie MediaLibrary for professional media management
- **Collections**: `featured` (first image), `gallery` (additional images)
- **URLs**: Processed through `getMediaUrls()` helper method
- **Conversions**: Automatic thumbnail/resize generation

### Status Management
- **Content Status**: Links to unified `content_statuses` table
- **Values**: `draft`, `published`, `archived`
- **Published At**: Automatically set when status changes to `published`
- **Public Visibility**: Only `published` content visible to unauthenticated users

### Authorization
- **View**: Public for published content, policy-based for unpublished
- **Create/Update/Delete**: Requires appropriate permissions via NewsPolicy
- **Ownership**: Authors can manage their own content, editors can manage all