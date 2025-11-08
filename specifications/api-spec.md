# API Documentation
- [1. Introduction](#1-introduction)
- [2. Common Formats](#2-common-formats)
- [3. Authentication](#3-authentication)
- [4. Media Handling](#4-media-handling)
- [5. Search](#5-search)
- [6. Rate Limiting](#6-rate-limiting)
- [7. Security](#7-security)

## 1. Introduction
### API Versioning
- All endpoints prefixed with `/api/v1`
- Versions are never removed without 6 months notice
- Deprecated endpoints marked with `Deprecated` header

### CORS Configuration
```http
Access-Control-Allow-Origin: [configured domains]
Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS
Access-Control-Allow-Headers: Content-Type, Authorization, Accept-Language
Access-Control-Max-Age: 86400
```

## 2. Common Formats
### Request Headers
```http
Accept-Language: dv|ar|en
Authorization: Bearer {token}
Content-Type: application/json
```

### Success Response
```json
{
  "status": "success",
  "data": {
    // Response data here
  },
  "meta": {
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 100,
      "last_page": 7
    },
    "language": "dv|ar|en"
  }
}
```

### Error Response
```json
{
  "status": "error",
  "error": {
    "code": "ERROR_CODE",
    "message": "Human readable message",
    "details": {
      // Additional error details
    }
  }
}
```

### Error Codes
- `AUTH_REQUIRED`: Authentication required
- `INVALID_CREDENTIALS`: Invalid credentials
- `PERMISSION_DENIED`: Permission denied
- `RESOURCE_NOT_FOUND`: Resource not found
- `VALIDATION_ERROR`: Input validation failed
- `RATE_LIMIT_EXCEEDED`: Rate limit exceeded
- `MEDIA_UPLOAD_FAILED`: File upload failed
- `INVALID_FILE_TYPE`: Unsupported file type
- `FILE_TOO_LARGE`: File exceeds size limit

### Common Parameters

- `language`: Filter content by language (dv|ar|en)
- `page`: Page number for pagination (min: 1)
- `per_page`: Items per page (default: 15, max: 50)
- `sort`: Sort field
- `order`: Sort order (asc|desc)
- `include`: Related resources to include

## 3. Authentication
### Google Workspace Flow
1. Client initiates Google Sign-In
2. Exchange token:
```http
POST /api/v1/auth/google/callback
{
  "token": "google_oauth_token"
}
```

### Token Management
- Tokens expire after 1 hour
- Refresh token before expiry
- Include in Authorization header
- Invalidate on logout

## 4. Media Handling
### File Upload
```http
POST /api/v1/media/upload
Content-Type: multipart/form-data
```

### Supported MIME Types
#### Images:
- image/jpeg
- image/png
- image/gif
- image/webp
- image/avif

#### Documents:
- application/pdf
- application/vnd.openxmlformats-officedocument.wordprocessingml.document
- application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
- application/vnd.openxmlformats-officedocument.presentationml.presentation
- text/plain
- text/csv

### Upload Parameters
```json
{
  "file": "binary_data",
  "type": "image|document",
  "collection": "news|gallery|downloads",
  "meta": {
    "alt_text": "string",
    "description": "string",
    "language": "dv|ar|en",
    "compression": {
      "quality": 85,
      "max_width": 2000,
      "max_height": 2000
    }
  }
}
```

## 5. Search
### Parameters
- `q`: Search query string
- `type`: Filter by content type
- `language`: Filter by language
- `relevance`: Sort by relevance (default) or date
- `from_date`: Filter from date
- `to_date`: Filter to date

## 6. Rate Limiting
### Limits by Resource
#### Authentication:
- Login: 5/minute per IP
- Token refresh: 30/hour per user

#### Content:
- File uploads: 100/hour per user
- Content creation: 50/hour per user
- API requests: 1000/hour per user
- Search: 100/minute per user

#### Headers
```http
X-RateLimit-Limit: [limit]
X-RateLimit-Remaining: [remaining]
X-RateLimit-Reset: [timestamp]
X-RateLimit-Resource: [resource]
```

## 7. Security
### 7.1 Requirements
- HTTPS required for all requests
- CORS restrictions enforced
- File type validation
- Max file sizes enforced
- Token expiration
- Rate limiting

### 7.2 Dynamic Authorization
The API utilizes a dynamic authorization system where permissions can be resource-specific (e.g., `activity.club_name.manage`). Clients should be aware that authorization checks are granular and depend on the user's assigned roles and permissions, which are managed by the `UniversalPermissionService`.
