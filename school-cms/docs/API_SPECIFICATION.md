# API Specification - School CMS Enhanced Architecture

**Document Version**: 2.0  
**Last Updated**: 2025-09-13  
**API Version**: v1  
**Base URL**: `https://api.school.mv/api/v1`

## 📋 API Overview

This document defines the REST API specification for the School CMS system, focusing on flexible multilingual content delivery, enhanced search capabilities, and comprehensive analytics tracking.

**Key Features:**
- **Multilingual Content**: Dynamic language support with efficient locale filtering
- **Universal Search**: Cross-content-type search with type filtering
- **Enhanced Media**: Responsive image delivery with query parameters
- **Analytics Tracking**: Engagement metrics without performance impact
- **Flexible Validation**: Any-language content creation with consistent requirements

---

## 🔐 Authentication & Authorization

### **Authentication Method**
**Primary**: Laravel Sanctum Stateful (Cookie-based for Nuxt SSR)
```http
# 1. Get CSRF token
GET /sanctum/csrf-cookie

# 2. Login with credentials  
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "user@school.mv",
  "password": "password"
}

# 3. Subsequent requests use cookies automatically
GET /api/v1/news
Cookie: laravel_session=...; XSRF-TOKEN=...
```

### **Authorization Levels**
- **Public**: Unauthenticated access to published content
- **Authenticated**: Access to draft content based on permissions
- **Admin**: Full multilingual objects and management features
- **Super Admin**: System-wide access with restrictions on dangerous operations

---

## 📊 Response Formats

### **Standard Response Structure**
All API responses follow a consistent format:

```json
{
  "status": "success|error",
  "data": {}, 
  "message": "Human readable message",
  "meta": {
    "timestamp": "2025-09-13T10:30:00.000000Z",
    "version": "v1"
  }
}
```

### **Error Response Format**
```json
{
  "status": "error",
  "message": "Validation failed",
  "errors": {
    "title.dv": ["The Dhivehi title field is required."],
    "content.dv": ["The Dhivehi content field is required."]
  },
  "error_code": "VALIDATION_FAILED",
  "meta": {
    "timestamp": "2025-09-13T10:30:00.000000Z",
    "version": "v1"
  }
}
```

### **Pagination Response Format**
```json
{
  "status": "success",
  "data": [...],
  "pagination": {
    "current_page": 1,
    "per_page": 15,
    "total": 150,
    "last_page": 10,
    "from": 1,
    "to": 15
  },
  "links": {
    "first": "/api/v1/news?page=1",
    "last": "/api/v1/news?page=10",
    "prev": null,
    "next": "/api/v1/news?page=2"
  }
}
```

---

## 🌐 Multilingual API Behavior

### **Public API (Unauthenticated)**
Returns single localized content based on request language:

**Language Detection Priority:**
1. `?language=dv` query parameter
2. `Accept-Language: dv` header  
3. Default fallback: `dv` → `en` → any available

**Response Format:**
```json
{
  "id": 1,
  "title": "ޚަބަރުގެ ނަން",          // Single language
  "content": "ޚަބަރުގެ ތަފްސީލު...",   // Single language
  "category": {
    "display_name": "ޢާންމު"         // Localized display name
  }
}
```

### **Admin API (Authenticated)**
Returns full multilingual objects for content management:

```json
{
  "id": 1,
  "titles": {                     // Full multilingual object
    "en": "Sample News Article",
    "dv": "ޚަބަރުގެ ނަން", 
    "ar": null
  },
  "content": {                     // Full multilingual object
    "en": "Article content...",
    "dv": "ޚަބަރުގެ ތަފްސީލު...",
    "ar": null
  },
  "category": {
    "display_name_en": "General",
    "display_name_dv": "ޢާންމު",
    "display_name_ar": "عام"
  }
}
```

---

## 📝 Content API Endpoints

### **News API**
```http
# List news articles
GET /api/v1/news
  ?page=1&per_page=15
  &search=robotics
  &sort_by=published_at&sort_dir=desc
  &status=published
  &featured=true
  &category=academic
  &language=dv
  &tags=science,education

# Get single news article  
GET /api/v1/news/{id|slug}
  ?language=dv

# Create news article (Admin)
POST /api/v1/news
Content-Type: application/json

{
  "slug": "robotics-competition",
  "news_category_id": 1,
  "titles": {
    "dv": "ރޯބޮޓިކްސް މުބާރާތް"
  },
  "content": {
    "dv": "މުބާރާތުގެ ތަފްސީލު..."
  },
  "short_description": {
    "dv": "ކުރު ތަޢާރަފް"
  },
  "tags": ["robotics", "competition", "stem"],
  "featured": true,
  "media": [1, 2, 3]
}

# Update news article (Admin)
PUT /api/v1/news/{id}

# Delete news article (Admin)  
DELETE /api/v1/news/{id}

# Track view
POST /api/v1/news/{id}/view

# Track share
POST /api/v1/news/{id}/share
```

### **Events API**
```http
# List events
GET /api/v1/events
  ?upcoming=true
  &featured=true
  &sort_by=event_start

# Get single event
GET /api/v1/events/{id|slug}

# Create event (Admin)
POST /api/v1/events
{
  "slug": "sports-day-2025",
  "event_status_id": 1,
  "event_start": "2025-10-15T08:00:00Z",
  "event_end": "2025-10-15T17:00:00Z",
  "venue": "School Sports Ground",
  "titles": {
    "dv": "ކުޅިވަރު ދުވަސް"
  },
  "description": {
    "dv": "ވާރުޞިކު ކުޅިވަރު ދުވަހުގެ ތަފްސީލު"
  },
  "tags": ["sports", "annual", "competition"]
}
```

### **Activities API**
```http
# List activities
GET /api/v1/activities
  ?type=club
  &featured=true

# Get single activity with recent posts
GET /api/v1/activities/{id|slug}

# Get activity posts
GET /api/v1/activities/{id|slug}/posts
  ?search=project
  &sort_by=published_at
  &featured=true

# Create activity (Admin)
POST /api/v1/activities
{
  "slug": "robotics-club",
  "activity_type_id": 1,
  "page_id": 5,           // Optional overview page
  "titles": {
    "dv": "ރޯބޮޓިކްސް ކުލަބް"
  },
  "description": {
    "dv": "ޓެކްނޮލޮޖީ ކުލަބް"
  },
  "moderators": [3, 5, 7]
}
```

### **Activity Posts API**
```http
# List posts for activity
GET /api/v1/activities/{activity_id}/posts

# Global activity posts
GET /api/v1/activity-posts
  ?activity=robotics-club
  &type=achievement
  &search=competition

# Create activity post (Moderator)
POST /api/v1/activities/{activity_id}/posts
{
  "slug": "latest-project",
  "activity_post_type_id": 1,
  "titles": {
    "en": "Latest Project Update"
  },
  "content": {
    "en": "Our latest robotics project..."
  },
  "tags": ["project", "update", "robotics"],
  "featured": true
}
```

---

## 🔍 Enhanced Search API

### **Global Search Endpoint**
```http
# Cross-content search
GET /api/v1/search
  ?q=robotics
  &type=news,events,activities
  &limit=20
  &language=dv

# Response format
{
  "status": "success",
  "data": {
    "news": [
      {
        "id": 1,
        "type": "news",
        "title": "ރޯބޮޓިކްސް ޚަބަރު",
        "excerpt": "ޚަބަރުގެ ކުރު ތަޢާރަފް",
        "url": "/api/v1/news/1",
        "published_at": "2025-09-10T10:00:00Z"
      }
    ],
    "events": [...],
    "activities": [...]
  },
  "meta": {
    "total_results": 25,
    "search_time": "0.045s"
  }
}
```

### **Content-Specific Search**
Each content endpoint supports advanced search:
```http
GET /api/v1/news?search=robotics&tags=science,education
GET /api/v1/events?search=sports&venue=school+ground
GET /api/v1/downloads?search=handbook&category=academic
```

---

## 📊 Analytics API Endpoints

### **View Tracking**
```http
# Track content views (rate limited)
POST /api/v1/news/{id}/view
POST /api/v1/events/{id}/view  
POST /api/v1/activities/{id}/view
POST /api/v1/galleries/{id}/view

# Response (success)
{
  "status": "success",
  "message": "View tracked successfully"
}

# Response (rate limited)
{
  "status": "success", 
  "message": "View already recorded recently"
}
```

### **Engagement Tracking**
```http
# Track shares
POST /api/v1/news/{id}/share
POST /api/v1/events/{id}/share

# Track downloads  
POST /api/v1/downloads/{id}/download

# Get analytics (Admin only)
GET /api/v1/analytics/content/{type}/{id}
{
  "status": "success",
  "data": {
    "views": {
      "today": 25,
      "week": 180,
      "month": 750,
      "total": 1250
    },
    "shares": {
      "total": 45
    },
    "popular_periods": ["2025-09-10", "2025-09-11"]
  }
}
```

---

## 🖼️ Enhanced Media API

### **Media Endpoints**
```http
# Get media info
GET /api/v1/media/{id}

# Get optimized media
GET /api/v1/media/{id}
  ?size=thumbnail
  &format=webp
  &quality=80
  &width=800
  &height=600
  &crop=center

# Upload media (Admin)
POST /api/v1/media
Content-Type: multipart/form-data

file: [binary]
collection: featured
alt_text: "Image description"

# Response
{
  "status": "success",
  "data": {
    "id": 123,
    "original_url": "/storage/media/image.jpg",
    "urls": {
      "thumbnail": "/api/v1/media/123?size=thumbnail",
      "medium": "/api/v1/media/123?size=medium", 
      "large": "/api/v1/media/123?size=large"
    },
    "meta": {
      "size": 245760,
      "dimensions": "1920x1080",
      "format": "jpeg"
    }
  }
}
```

### **Media Query Parameters**
| Parameter | Values | Description |
|-----------|--------|-------------|
| `size` | thumbnail, medium, large | Predefined size presets |
| `width` | integer | Custom width in pixels |
| `height` | integer | Custom height in pixels |
| `format` | webp, jpg, png | Output format |
| `quality` | 1-100 | Compression quality |
| `crop` | center, top, bottom | Crop anchor point |

---

## 📋 Content Management Endpoints

### **Featured Content**
```http
# Get featured content across all types (Public)
GET /api/v1/featured
  ?limit=5
  &types=news,events,pages

# Response
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "type": "news",
      "title": "ޚަބަރުގެ ނަން",
      "featured_image": "/api/v1/media/1?size=medium",
      "published_at": "2025-09-10T10:00:00Z",
      "url": "/api/v1/news/1"
    },
    {
      "id": 2,
      "type": "event",
      "title": "ކުޅިވަރު ދުވަސް",
      "featured_image": "/api/v1/media/2?size=medium",
      "event_start": "2025-10-15T08:00:00Z",
      "url": "/api/v1/events/2"
    }
  ]
}
```

### **Categories & Lookup Data**
```http
# Get news categories
GET /api/v1/news/categories

# Get activity types
GET /api/v1/activities/types

# Get all content statuses
GET /api/v1/content/statuses

# Response format (multilingual)
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "name": "academic",
      "display_name": "ތަޢުލީމީ",      // Localized for public
      "display_names": {              // Full object for admin
        "en": "Academic",
        "dv": "ތަޢުލީމީ", 
        "ar": "أكاديمي"
      }
    }
  ]
}
```

---

## 🏷️ Tags & SEO Endpoints

### **Tag Management**
```http
# Get popular tags
GET /api/v1/tags
  ?type=news
  &limit=20

# Get content by tag
GET /api/v1/tags/{tag}/content
  ?type=news,events

# Response
{
  "status": "success",
  "data": {
    "tag": "robotics",
    "content": [
      {
        "type": "news",
        "items": [...]
      },
      {
        "type": "events", 
        "items": [...]
      }
    ],
    "total_count": 15
  }
}
```

### **SEO Meta Endpoints**
```http
# Get SEO data for content (Admin)
GET /api/v1/seo/news/{id}

# Response
{
  "status": "success",
  "data": {
    "meta_title": "ޚަބަރުގެ ނަން - މަދަރުސާގެ ނަން",
    "meta_description": "ޚަބަރުގެ ކުރު ތަޢާރަފް",
    "keywords": [
      "arabiyya",
      "arabiyyaschool", 
      "almadhrasathularabiyyathulislamiyya",
      "news",
      "robotics",
      "competition"
    ],
    "og_title": "ޚަބަރުގެ ނަން",
    "og_description": "ޚަބަރުގެ ކުރު ތަޢާރަފް",
    "og_image": "/api/v1/media/1?size=large",
    "canonical_url": "https://school.mv/news/robotics-competition"
  }
}
```

---

## 📊 Query Parameters

### **Common Parameters**
| Parameter | Type | Description | Default |
|-----------|------|-------------|---------|
| `page` | integer | Page number | 1 |
| `per_page` | integer | Items per page (max 50) | 15 |
| `language` | string | Content language (en/dv/ar) | Auto-detect |
| `search` | string | Search query | - |
| `sort_by` | string | Sort field | published_at |
| `sort_dir` | string | Sort direction (asc/desc) | desc |

### **Filter Parameters**
| Parameter | Type | Description |
|-----------|------|-------------|
| `status` | string | Content status (draft/published/archived) |
| `featured` | boolean | Featured content only |
| `category` | string | Category slug or ID |
| `tags` | string | Comma-separated tags |
| `date_from` | date | Start date filter |
| `date_to` | date | End date filter |
| `author` | integer | Author ID filter |

### **Search Parameters**
| Parameter | Type | Description |
|-----------|------|-------------|
| `q` | string | Search query |
| `type` | string | Content types (comma-separated) |
| `limit` | integer | Results per type (max 50) |
| `exact` | boolean | Exact phrase search |

---

## ⚡ Performance Considerations

### **Caching Strategy**
- **Translation Data**: Cached per locale for 1 hour
- **Featured Content**: Cached for 15 minutes
- **Search Results**: Cached for 5 minutes
- **Media URLs**: Cached for 24 hours with CDN

### **Rate Limiting**
- **Public API**: 60 requests/minute per IP
- **Authenticated API**: 1000 requests/minute per user
- **Search API**: 30 requests/minute per IP
- **Analytics Tracking**: 1 request/5 minutes per content per IP

### **Pagination Limits**
- **Default per_page**: 15
- **Maximum per_page**: 50
- **Search results**: 20 per type
- **Featured content**: 5 items maximum

---

## 🚨 Error Codes

### **Standard HTTP Status Codes**
- `200` - Success
- `201` - Created
- `204` - No Content (delete success)
- `400` - Bad Request (validation errors)
- `401` - Unauthorized (authentication required)
- `403` - Forbidden (insufficient permissions)
- `404` - Not Found
- `422` - Unprocessable Entity (validation failed)
- `429` - Too Many Requests (rate limited)
- `500` - Internal Server Error

### **Custom Error Codes**
- `VALIDATION_FAILED` - Form validation errors
- `LANGUAGE_REQUIRED` - Missing required language content
- `TRANSLATION_MISSING` - Requested translation not available
- `MEDIA_UPLOAD_FAILED` - File upload error
- `SEARCH_QUERY_TOO_SHORT` - Search query under minimum length
- `TAG_LIMIT_EXCEEDED` - Too many tags specified
- `CONTENT_NOT_PUBLISHED` - Attempting to access unpublished content

---

## 🔗 API Evolution & Versioning

### **Versioning Strategy**
- **URL Versioning**: `/api/v1/`, `/api/v2/`
- **Backward Compatibility**: v1 maintained for 12 months after v2 release
- **Breaking Changes**: Only in new major versions
- **Feature Additions**: Added to current version without breaking changes

### **Planned Enhancements**
- **WebSocket Support**: Real-time notifications for admin users
- **GraphQL Endpoint**: For complex nested queries
- **Webhook System**: For third-party integrations
- **Advanced Analytics**: Detailed content performance metrics

---

*Document maintained by API development team*  
*Next review: 2025-10-01*  
*Version history available in git repository*