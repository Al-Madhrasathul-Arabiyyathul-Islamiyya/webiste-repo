# Software Requirements Specification
+ [1. System Overview](#1-system-overview)
    - [1.1 Technology Stack](#11-technology-stack)
    - [1.2 Multilingual Support](#12-multilingual-support)
+ [2. Database Schema](#2-database-schema)
    - [2.1 Core Tables](#21-core-tables)
    - [2.2 Content Tables](#22-content-tables)
    - [2.3 Media Relationships](#23-media-relationships)
    - [2.4 Settings Tables](#24-settings-tables)
    - [2.5 User Management Tables](#25-user-management-tables)
+ [3. Core Features](#3-core-features)
    - [3.0 RTL Implementation](#30-rtl-implementation)
    - [3.1 Content Management](#31-content-management)
    - [3.2 Permission System](#32-permission-system)
    - [3.3 Frontend Features](#33-frontend-features)
    - [3.4 Media and Document Handling](#34-media-and-document-handling)
    - [3.5 Rich Text Editor Implementation](#35-rich-text-editor-implementation)
      * [Editor Requirements](#editor-requirements)
      * [Storage Format](#storage-format)
    - [Content Display](#content-display)
    - [Editor Configuration](#editor-configuration)
    - [3.6 Delta to HTML Conversion](#36-delta-to-html-conversion)
      * [Requirements](#requirements)
      * [Core Features](#core-features)
      * [Implementation Details](#implementation-details)
+ [4. API Endpoints](#4-api-endpoints)
    - [4.1 Content APIs](#41-content-apis)
    - [4.2 Authentication APIs](#42-authentication-apis)
+ [5. Security Requirements](#5-security-requirements)
    - [5.1 Authentication](#51-authentication)
    - [5.2 Authorization](#52-authorization)
+ [6. Performance Requirements](#6-performance-requirements)
    - [6.1 Optimization](#61-optimization)
    - [6.2 Shared Hosting Considerations](#62-shared-hosting-considerations)
+ [7. Integration Requirements](#7-integration-requirements)
    - [7.1 Google Cloud Services](#71-google-cloud-services)
    - [7.2 Other Services](#72-other-services)
    - [7.3 Cloud Storage Configuration](#73-cloud-storage-configuration)
+ [8. Deployment Requirements](#8-deployment-requirements)
    - [8.1 Environment Setup](#81-environment-setup)
    - [8.2 Backup Strategy](#82-backup-strategy)
+ [9. Testing Requirements](#9-testing-requirements)
    - [9.1 RTL Testing](#91-rtl-testing)
    - [9.2 Performance Testing](#92-performance-testing)
    - [9.3 Security Testing](#93-security-testing)


## NOTE:
A little outdated but the general idea and spec should still be understandable from this. Especially the models.


## School Website Content Management System

### 1. System Overview

#### 1.1 Technology Stack
- Framework: Laravel
- Database: MySQL
- Hosting: Shared Hosting Environment
- Authentication: Google Workspace Integration (Primary) with Local Authentication fallback

#### 1.2 Multilingual Support
- Primary Language: Dhivehi
- Secondary Languages: Arabic, English
- All content must support three languages
- RTL support required for both Arabic and Dhivehi interfaces
- Content direction handling for mixed RTL/LTR content

### 2. Database Schema
For detailed schema, refer to [Database Schema](tech-spec-database-schema.md).

#### 2.5 User Management Tables
For detailed schema, refer to [User Management Tables](tech-spec-user-management-tables.md).

### 3. Core Features

#### 3.0 RTL Implementation
- HTML dir attribute management based on language
- CSS logical properties for RTL/LTR layouts
- Database considerations:
  - Proper UTF-8 character encoding (utf8mb4)
  - Proper collation for Arabic and Dhivehi text
- Frontend considerations:
  - RTL-aware grid systems
  - Bi-directional UI components
  - RTL-specific stylesheets
  - Proper text alignment in forms
  - Icon and button direction adaptation
- Rich text editor requirements:
  - Support for RTL text direction
  - Proper handling of mixed RTL/LTR content
  - Proper text alignment tools

#### 3.1 Content Management
- All content types support multilingual entries
- Draft/Published status for all content
- Media library for images and documents
- Rich text editor with image upload support
- SEO metadata management
- Social media integration for content sharing

#### 3.2 Permission System
For detailed explanation, refer to [Permission System](tech-spec-permission-system.md).

#### 3.3 Frontend Features
- Responsive design
- Language switcher
- Search functionality
- Social media integration
- Contact form with Google ReCaptcha
- Dynamic navigation menu
- Breadcrumb navigation

#### 3.4 Media and Document Handling
- Supported image formats:
  - JPEG/JPG
  - PNG
  - GIF
  - WebP
  - AVIF
- Supported document formats:
  - PDF (application/pdf)
  - Microsoft Office (application/vnd.openxmlformats-officedocument.*)
    - Word (DOCX)
    - Excel (XLSX)
    - PowerPoint (PPTX)
  - Plain Text (text/plain)
  - CSV (text/csv)
- File size limits:
  - Images: maximum 10MB
  - Documents: maximum 20MB
- Image optimization:
  - Automatic WebP conversion
  - Resize large images (max 2000px width/height)
  - Strip EXIF data
  - Quality compression (85% for JPEG)
- Thumbnail generation:
  - Small (300x300)
  - Medium (800x800)
  - Maintain aspect ratio
  - Generate PDF previews for documents
- Storage organization:
  - Separate paths for original and optimized versions
  - Structured folders by content type and date
  - Maintain original filenames with unique prefix

#### 3.5 Rich Text Editor Implementation

##### Editor Requirements
- Framework: Lexical (Can fallback to TinyMCE if proving to be difficult)
- Key Features Required:
  - RTL support for Dhivehi and Arabic content
  - Image upload and embedding
  - Basic formatting (bold, italic, underline)
  - Lists (ordered and unordered)
  - Headers (H1-H4)
  - Text alignment (left, right, center)
  - Direction control (LTR/RTL)
  - Tables
  - Link insertion
  - Clean paste from Word/Google Docs

##### Storage Format
- Content stored as Quill Delta JSON in translations table
- Example structure:
```json
{
  "ops": [
    { "insert": "Title\n", "attributes": { "header": 1, "direction": "rtl" } },
    { "insert": "Content paragraph", "attributes": { "direction": "rtl" } },
    { "insert": "\n" }
  ]
}
```

#### Content Display
- Server-side Delta to HTML conversion for SEO
- Client-side rendering for dynamic content
- Print-friendly CSS styles for content pages
- Responsive image handling within content

#### Editor Configuration
- Custom toolbar layout:
```js
[
  ['bold', 'italic', 'underline'],
  [{ 'header': [1, 2, 3, 4, false] }],
  [{ 'list': 'ordered'}, { 'list': 'bullet' }],
  [{ 'align': [] }],
  [{ 'direction': 'rtl' }],
  ['link', 'image', 'table'],
  ['clean']
]
```
- Image handling:
  - Direct upload to Cloud Storage
  - Automatic thumbnail generation
  - Maximum dimensions enforcement
  - Alt text requirement

#### 3.6 Delta to HTML Conversion

##### Requirements
- Pure PHP implementation for shared hosting compatibility
- Support for all Quill Delta operations
- Caching of converted HTML
- Proper handling of RTL content
- SEO-friendly output

##### Core Features
- Basic Operations:
```php
  - Text formatting (bold, italic, underline)
  - Headers (h1 to h4)
  - Lists (ordered and unordered)
  - Links
  - Images with alt text
  - Tables
  - Text alignment and direction
```

##### Implementation Details

- Conversion Flow:
  1. Parse Delta JSON
  2. Build DOM structure
  3. Apply formatting attributes
  4. Generate semantic HTML
  5. Cache result
- Caching Strategy
  - Cache key: content_type:id:language:timestamp
  - Cache duration: Until content update
  - Automatic cache invalidation on content update
- HTML Output Requirements:
  - Semantic HTML5 elements
  - Proper nesting of elements
  - RTL/LTR direction attributes
  - Schema.org markup where applicable
  - Responsive image attributes
  - Accessibility attributes
- Error Handling:
  - Graceful fallback for invalid Delta
  - Logging of conversion errors
  - Maintain content structure even if formatting fails

### 4. API Endpoints

#### 4.1 Content APIs
```
GET /api/v1/content/{type}/{id}
GET /api/v1/news
GET /api/v1/events
GET /api/v1/activities
GET /api/v1/galleries
GET /api/v1/downloads
```

#### 4.2 Authentication APIs
```
POST /api/v1/auth/google/callback
POST /api/v1/auth/login
POST /api/v1/auth/logout
```

### 5. Security Requirements

#### 5.1 Authentication
- Google Workspace SSO integration
- Local authentication as fallback
- Password policies for local accounts
- Session management
- CSRF protection

#### 5.2 Authorization
- Role-based access control
- Activity-specific moderator access
- Content approval workflow
- Audit logging for sensitive operations

### 6. Performance Requirements

#### 6.1 Optimization
- Image optimization and lazy loading
- Content caching
- Database query optimization
- Assets minification and combination

#### 6.2 Shared Hosting Considerations
- Memory usage optimization
- Database connection pooling
- File upload size limitations
- Concurrent user handling

### 7. Integration Requirements

#### 7.1 Google Cloud Services
- Cloud Storage for media files (Free tier)
- Cloud Run email utility via Pub/Sub
- Google Workspace API for authentication
- Google Drive API for backups

#### 7.2 Other Services
- Social media APIs (Twitter, Facebook)
- Google Maps API

#### 7.3 Cloud Storage Configuration
- Service account with minimal required permissions
- Default bucket with lifecycle management
  - 30-day retention for temporary files
  - Move infrequently accessed files to cold storage after 90 days
- CORS configuration for direct uploads
- File organization structure:
  - /news/{year}/{month}/
  - /galleries/{gallery_id}/
  - /downloads/{category}/
  - /temp/
- Backup bucket in different region

### 8. Deployment Requirements

#### 8.1 Environment Setup
- PHP >= 8.1
- MySQL >= 5.7
- SSL certificate
- Scheduler for cron jobs
- File permissions setup

#### 8.2 Backup Strategy
- Daily database dumps to Google Shared Drive via cron
- Media files sync to Google Shared Drive
- Retain last 7 daily backups
- Monthly backups retained for 1 year
- Configuration files version controlled

### 9. Testing Requirements

#### 9.1 RTL Testing
- Content display in RTL languages
- Form input handling
- File upload with RTL filenames
- Mixed content display (RTL/LTR)

#### 9.2 Performance Testing
- Load testing within shared hosting limits
- Media upload/download speeds
- Cloud Storage integration
- Database query performance

#### 9.3 Security Testing
- Google Workspace authentication
- Role-based access control
- File upload security
- XSS prevention
