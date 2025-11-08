# Pages API Resource Documentation

## Model Overview
The Pages model represents static content pages such as About Us, Contact, Policies, and other institutional content. Pages support multilingual content and can be categorized by content type for organizational purposes.

## Database Fields

### Core Fields
| Field        | Type             | Description                  | Required | Notes                          |
|--------------|------------------|------------------------------|----------|--------------------------------|
| `id`         | bigint           | Primary key                  | Auto     | Auto-increment                 |
| `slug`       | varchar          | URL-friendly identifier      | Yes      | Unique, lowercase with hyphens |
| `featured`   | tinyint(boolean) | Featured status for homepage | No       | Default: false                 |
| `meta`       | longtext(JSON)   | SEO and additional metadata  | No       | JSON object for SEO fields     |
| `created_at` | timestamp        | Record creation time         | Auto     | Laravel timestamp              |
| `updated_at` | timestamp        | Last update time             | Auto     | Laravel timestamp              |

### Relationship Fields
| Field                  | Type   | Reference             | Required | Notes                                                    |
|------------------------|--------|-----------------------|----------|----------------------------------------------------------|
| `author_id`            | bigint | users.id              | No       | Page author/last editor                                  |
| `page_content_type_id` | bigint | page_content_types.id | Yes      | Page category (institutional/general/history/governance) |
| `content_status_id`    | bigint | content_statuses.id   | Yes      | Publication status (draft/published/archived)            |

### Translation Fields (via translations table)
| Field               | Languages  | Type     | Required | Notes                                     |
|---------------------|------------|----------|----------|-------------------------------------------|
| `title`             | en, dv, ar | text     | Yes (dv) | Page title                                |
| `content`           | en, dv, ar | longtext | Yes (dv) | Main page content (supports rich content) |
| `short_description` | en, dv, ar | text     | No       | Meta description/excerpt                  |

### Related Models
- **Author**: User model (belongsTo) - Page editor
- **PageContentType**: PageContentType model (belongsTo) - Page categorization
- **ContentStatus**: ContentStatus model (belongsTo) - Publication status
- **Media**: Media files via Spatie MediaLibrary (morphMany)

## Required Fields for Creation

### API Creation Requirements
```json
{
  "slug": "required|string|max:255|unique:pages,slug|regex:/^[a-z0-9-]+$/",
  "page_content_type_id": "required|integer|exists:page_content_types,id",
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
- `short_description` - Meta description in multiple languages
- `featured` - Featured flag (defaults to false)
- `status` - Content status (defaults to 'draft')
- `author_id` - Page author (defaults to current user)
- `media` - Array of media IDs for page images
- `meta` - SEO metadata object

## API Response Formats

### Public API Response (Unauthenticated Users)
Returns single localized content based on Accept-Language header or `?language=` parameter.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "about-us",
    "title": "މަދަރުސާގެ ތަޢާރަފް",
    "content": "މިއީ އަހަރެމެންގެ މަދަރުސާގެ ތަފްސީލު ތަޢާރަފެކެވެ...",
    "short_description": "މަދަރުސާގެ ތަާރީޚާއި ދޭ ޚިދުމަތްތަކުގެ ތަޢާރަފް",
    "featured": false,
    "status": "published",
    "page_content_type": {
      "id": 1,
      "name": "institutional",
      "display_name": "ތަންފީޒީ"
    },
    "author": {
      "id": 2,
      "name": "Content Manager",
      "designation": "Communications Officer"
    },
    "media": [
      {
        "id": 4,
        "url": "https://example.com/media/school-building.jpg",
        "type": "image",
        "collection": "featured"
      }
    ],
    "meta": {
      "meta_title": "މަދަރުސާގެ ތަޢާރަފް",
      "meta_description": "މަދަރުސާގެ ތަާރީޚާއި ދޭ ޚިދުމަތްތަކުގެ ތަޢާރަފް",
      "og_image": "https://example.com/media/school-og-image.jpg"
    },
    "created_at": "2025-08-01T09:00:00.000000Z",
    "updated_at": "2025-09-05T14:30:00.000000Z"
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
    "slug": "about-us",
    "titles": {
      "en": "About Us",
      "dv": "މަދަރުސާގެ ތަޢާރަފް",
      "ar": "من نحن"
    },
    "content": {
      "en": "This is our comprehensive school overview...",
      "dv": "މިއީ އަހަރެމެންގެ މަދަރުސާގެ ތަފްސީލު ތަޢާރަފެކެވެ...",
      "ar": "هذا هو نظرة عامة شاملة على مدرستنا..."
    },
    "short_description": {
      "en": "School history and services overview",
      "dv": "މަދަރުސާގެ ތަާރީޚާއި ދޭ ޚިދުމަތްތަކުގެ ތަޢާރަފް",
      "ar": "نظرة عامة على تاريخ المدرسة والخدمات"
    },
    "featured": false,
    "status": "published",
    "page_content_type": {
      "id": 1,
      "name": "institutional",
      "display_name_en": "Institutional",
      "display_name_dv": "ތަންފީޒީ",
      "display_name_ar": "مؤسسي"
    },
    "author": {
      "id": 2,
      "name": "Content Manager",
      "designation": "Communications Officer"
    },
    "media": [
      {
        "id": 4,
        "url": "https://example.com/media/school-building.jpg",
        "type": "image",
        "collection": "featured"
      },
      {
        "id": 5,
        "url": "https://example.com/media/school-history.jpg",
        "type": "image",
        "collection": "gallery"
      }
    ],
    "meta": {
      "meta_title": {
        "en": "About Us - School Name",
        "dv": "މަދަރުސާގެ ތަޢާރަފް - މަދަރުސާގެ ނަން",
        "ar": "من نحن - اسم المدرسة"
      },
      "meta_description": {
        "en": "School history and services overview",
        "dv": "މަދަރުސާގެ ތަާރީޚާއި ދޭ ޚިދުމަތްތަކުގެ ތަޢާރަފް",
        "ar": "نظرة عامة على تاريخ المدرسة والخدمات"
      },
      "og_image": "https://example.com/media/school-og-image.jpg",
      "canonical_url": "https://school.mv/about-us",
      "robots": "index,follow"
    },
    "created_at": "2025-08-01T09:00:00.000000Z",
    "updated_at": "2025-09-05T14:30:00.000000Z"
  }
}
```

## Field Notes

### Page Content Types
- **Reference**: Links to `page_content_types` lookup table
- **Common Types**:
  - `institutional` - About, Mission, Vision pages
  - `general` - Contact, FAQ, general information
  - `history` - School history, milestones
  - `governance` - Policies, procedures, governance
  - `academic` - Academic programs, curriculum
- **Filtering**: API supports filtering by content type
- **Navigation**: Used for organizing pages in menus and sitemaps

### SEO and Meta Information
- **meta Field**: JSON object containing SEO-related data
- **Multilingual Meta**: Meta titles and descriptions in all languages
- **OpenGraph**: Support for social media sharing optimization
- **Canonical URLs**: For SEO duplicate content prevention
- **Robots**: Search engine indexing instructions

### Static Content Management
- **Long-form Content**: Rich text content with formatting support
- **Media Integration**: Images, documents, and other media embedded in content
- **Version Control**: Author tracking for content updates
- **Templates**: Different page layouts based on content type

### Featured Pages
- **Homepage Integration**: Featured pages can appear in homepage sections
- **Carousel Support**: Featured pages with images for rotating banners
- **Priority Display**: Featured pages get priority in navigation and listings

### Media Handling
- **Featured Images**: Main page images for headers and social sharing
- **Content Media**: Embedded images and documents within page content
- **Gallery**: Additional images for comprehensive page illustration
- **File Downloads**: PDF documents, forms, and resources

### URL Structure
- **Slug-based**: Clean URLs using page slugs
- **Hierarchical**: Support for nested page structures (future enhancement)
- **Localized URLs**: Potential for language-specific URL paths

### Content Versioning
- **Author Tracking**: Last editor information
- **Update Timestamps**: Track when content was last modified
- **Audit Trail**: Can be extended with revision history

### Authorization
- **Public Pages**: Generally public once published
- **Draft Access**: Only editors can view unpublished pages
- **Edit Permissions**: Based on PagePolicy and content management roles
- **Content Types**: Some content types may require specific permissions