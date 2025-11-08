# OpenAPI 3.0 Specification - School CMS API

This directory contains the modular OpenAPI 3.0 specification for the School CMS API, showcasing the enhanced multilingual architecture with flexible validation, universal tagging, and advanced search capabilities.

## 📁 Structure

```
openapi/
├── openapi.yml                 # Main OpenAPI specification file
├── components/
│   ├── parameters/
│   │   └── common.yml          # Reusable query/path parameters
│   ├── responses/
│   │   └── common.yml          # Standard response patterns
│   └── schemas/
│       ├── common/             # Shared schemas
│       │   ├── api-response.yml    # Standard API response format
│       │   └── pagination.yml     # Pagination metadata
│       ├── public/             # Public API schemas (single language)
│       │   └── news.yml            # News schemas for public consumption
│       └── admin/              # Admin API schemas (multilingual)
│           └── news.yml            # News schemas for admin management
└── paths/
    ├── news.yml                # News API endpoints
    ├── search.yml              # Global search endpoints
    ├── media.yml               # Enhanced media API
    └── [other endpoints...]    # Additional API endpoints
```

## 🌐 Key Features Documented

### **Multilingual API Architecture**
- **Public API**: Single localized content based on Accept-Language header
- **Admin API**: Full multilingual objects for content management
- **Dynamic Language Detection**: Automatic locale detection with fallback logic
- **Flexible Validation**: Support any language combination (en/dv/ar)

### **Enhanced Search System**
- **Global Search**: Cross-content-type search with filtering
- **Type-Specific Search**: Targeted search within content types
- **Tag-Based Enhancement**: Improved relevance through tagging
- **Search Suggestions**: Autocomplete functionality

### **Advanced Media API**
- **On-the-Fly Optimization**: Query parameter-based image processing
- **Format Conversion**: JPEG, PNG, WebP support
- **Responsive Images**: Predefined and custom size generation
- **CDN-Ready**: Optimized caching headers

### **Analytics Integration**
- **Engagement Tracking**: View, share, download metrics
- **Rate Limiting**: Spam prevention for tracking endpoints
- **Detailed Analytics**: Admin-only comprehensive metrics

## 🔧 Validation & Tools

### **Redocly CLI Setup**
```bash
# Install Redocly CLI
npm install -g @redocly/cli

# Validate OpenAPI specification
redocly lint docs/openapi/openapi.yml

# Generate documentation
redocly build-docs docs/openapi/openapi.yml --output docs/api-documentation/

# Bundle specification into single file
redocly bundle docs/openapi/openapi.yml --output dist/school-cms-api.yml
```

### **Validation Configuration**
Create `.redocly.yaml` in project root:
```yaml
apis:
  school-cms@v1:
    root: docs/openapi/openapi.yml

rules:
  no-unused-components: error
  no-undefined-server-variable: error
  boolean-parameter-prefixes: 
    - is
    - has
    - can
    - should
  paths-kebab-case: error
  
extends:
  - recommended

decorators:
  remove-unused-components: on
```

## 📊 Response Format Examples

### **Public API Response (Single Language)**
```json
{
  "status": "success",
  "data": {
    "id": 1,
    "title": "ރޯބޮޓިކްސް މުބާރާތް",
    "content": "މުބާރާތުގެ ތަފްސީލު...",
    "category": {
      "display_name": "ތަޢުލީމީ"
    }
  },
  "message": "News retrieved successfully",
  "meta": {
    "timestamp": "2025-09-13T10:30:00.000000Z",
    "version": "v1"
  }
}
```

### **Admin API Response (Multilingual)**
```json
{
  "status": "success",
  "data": {
    "id": 1,
    "titles": {
      "en": "Robotics Competition",
      "dv": "ރޯބޮޓިކްސް މުބާރާތް",
      "ar": null
    },
    "content": {
      "en": "Competition details...",
      "dv": "މުބާރާތުގެ ތަފްސީލު...",
      "ar": null
    },
    "category": {
      "display_name_en": "Academic",
      "display_name_dv": "ތަޢުލީމީ", 
      "display_name_ar": "أكاديمي"
    },
    "seo_meta": {
      "keywords": ["arabiyya", "news", "robotics"],
      "meta_title": "ރޯބޮޓިކްސް މުބާރާތް - މަދަރުސާގެ ނަން"
    }
  },
  "message": "News retrieved successfully"
}
```

## 🏷️ Content Types Covered

- **News**: Articles, announcements, updates
- **Events**: School calendar, activities, programs  
- **Activities**: Clubs, uniform bodies, organizations
- **Activity Posts**: Content posted by activities
- **Pages**: Static institutional content
- **Announcements**: Official notices, alerts
- **Galleries**: Photo collections, media galleries
- **Downloads**: Files, documents, resources

## 🔍 Search Capabilities

### **Global Search Example**
```http
GET /api/v1/search?q=robotics&type=news,events&limit=10&language=dv

Response:
{
  "data": {
    "results": {
      "news": [...],
      "events": [...]
    },
    "suggestions": ["robotics competition", "stem education"]
  },
  "meta": {
    "total_results": 25,
    "search_time": "0.045s"
  }
}
```

### **Enhanced Media URLs**
```http
GET /api/v1/media/123?size=medium&format=webp&quality=80
GET /api/v1/media/123?width=800&height=600&crop=center&fit=cover
```

## 📈 Analytics Endpoints

```http
POST /api/v1/news/{id}/view     # Track article view
POST /api/v1/news/{id}/share    # Track article share
GET /api/v1/analytics/news/{id} # Get detailed analytics (Admin)
```

## 🎯 Next Steps

1. **Complete Endpoint Coverage**: Add remaining endpoints (activities, pages, etc.)
2. **Validation Testing**: Use Redocly CLI to validate specification
3. **Documentation Generation**: Create user-friendly API docs
4. **Contract Testing**: Validate actual API responses match specification
5. **Frontend Integration**: Use specification for SDK generation

## 🔗 Related Documentation

- [Technical Specification](../TECHNICAL_SPECIFICATION.md) - Architecture details
- [API Specification](../API_SPECIFICATION.md) - Endpoint documentation  
- [CLAUDE.md](../../CLAUDE.md) - Development context and progress

---

*OpenAPI specification maintained by API development team*  
*Last updated: 2025-09-13*  
*Specification version: 2.0.0*