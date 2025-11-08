# Downloads API Resource Documentation

## Model Overview
The Downloads model represents downloadable files and documents such as forms, policies, handbooks, and resources. It supports multilingual descriptions, categorization, and download tracking with access controls.

## Database Fields

### Core Fields
| Field            | Type             | Description                          | Required | Notes                                |
|------------------|------------------|--------------------------------------|----------|--------------------------------------|
| `id`             | bigint           | Primary key                          | Auto     | Auto-increment                       |
| `slug`           | varchar          | URL-friendly identifier              | Yes      | Unique, lowercase with hyphens       |
| `file_size`      | int              | File size in bytes                   | No       | Calculated from uploaded file        |
| `file_url`       | varchar          | Direct download URL                  | No       | Generated file path                  |
| `requires_login` | tinyint(boolean) | Authentication required for download | No       | Default: false                       |
| `download_count` | int              | Download counter                     | No       | Default: 0                           |
| `version`        | varchar          | Document version                     | No       | e.g., "1.0", "2023.1"                |
| `expiry_date`    | datetime         | Document expiration date             | No       | When document becomes obsolete       |
| `featured`       | tinyint(boolean) | Featured status for homepage         | No       | Default: false                       |
| `published_at`   | datetime         | Publication timestamp                | No       | Set when status changes to published |
| `created_at`     | timestamp        | Record creation time                 | Auto     | Laravel timestamp                    |
| `updated_at`     | timestamp        | Last update time                     | Auto     | Laravel timestamp                    |

### Relationship Fields
| Field                   | Type   | Reference              | Required | Notes                                         |
|-------------------------|--------|------------------------|----------|-----------------------------------------------|
| `author_id`             | bigint | users.id               | Yes      | Upload author/document owner                  |
| `download_category_id`  | bigint | download_categories.id | Yes      | Document category                             |
| `download_file_type_id` | bigint | download_file_types.id | Yes      | File type classification                      |
| `content_status_id`     | bigint | content_statuses.id    | Yes      | Publication status (draft/published/archived) |

### Translation Fields (via translations table)
| Field         | Languages  | Type     | Required | Notes                                        |
|---------------|------------|----------|----------|----------------------------------------------|
| `title`       | en, dv, ar | text     | Yes (dv) | Document title                               |
| `description` | en, dv, ar | longtext | No       | Document description (supports rich content) |

### Related Models
- **Author**: User model (belongsTo) - Document uploader
- **Category**: DownloadCategory model (belongsTo) - Document classification
- **FileType**: DownloadFileType model (belongsTo) - File format specification
- **ContentStatus**: ContentStatus model (belongsTo) - Publication status
- **Media**: Media files via Spatie MediaLibrary (morphMany) - Document files

## Required Fields for Creation

### API Creation Requirements
```json
{
  "slug": "required|string|max:255|unique:downloads,slug|regex:/^[a-z0-9-]+$/",
  "download_category_id": "required|integer|exists:download_categories,id",
  "download_file_type_id": "required|integer|exists:download_file_types,id",
  "titles": {
    "dv": "required|string|max:255"
  },
  "file": "required|file|max:10240"
}
```

### Optional Fields
- `titles.en`, `titles.ar` - Additional language titles
- `description.en`, `description.dv`, `description.ar` - Document descriptions
- `featured` - Featured flag (defaults to false)
- `requires_login` - Authentication requirement (defaults to false)
- `version` - Document version string
- `expiry_date` - Document expiration date
- `status` - Content status (defaults to 'draft')

## API Response Formats

### Public API Response (Unauthenticated Users)
Returns single localized content based on Accept-Language header or `?language=` parameter.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "admission-form-2025",
    "title": "2025 ވަނަ އަހަރުގެ ވަނަން ތަކުގެ ފޯމް",
    "description": "2025 ވަނަ އަހަރަށް ވަނަން ތަކުމަށް ބޭނުންވާ ފޯމް",
    "featured": true,
    "file_size": 245760,
    "file_size_formatted": "240 KB",
    "requires_login": false,
    "download_count": 1250,
    "version": "2025.1",
    "expiry_date": "2025-12-31T23:59:59.000000Z",
    "published_at": "2024-12-01T10:00:00.000000Z",
    "category": {
      "id": 1,
      "name": "academic",
      "display_name": "ތަޢުލީމީ"
    },
    "file_type": {
      "id": 1,
      "name": "pdf",
      "display_name": "PDF",
      "mime_type": "application/pdf"
    },
    "author": {
      "id": 3,
      "name": "Admissions Officer",
      "designation": "Student Services"
    },
    "download_url": "https://example.com/api/v1/downloads/1/download",
    "preview_available": true,
    "file_count": 1,
    "created_at": "2024-12-01T09:30:00.000000Z",
    "updated_at": "2024-12-01T10:00:00.000000Z"
  }
}
```

### Admin API Response (Authenticated Users with Permissions)
Returns full multilingual objects and file management details.

```json
{
  "status": "success",
  "data": {
    "id": 1,
    "slug": "admission-form-2025", 
    "titles": {
      "en": "Admission Form 2025",
      "dv": "2025 ވަނަ އަހަރުގެ ވަނަން ތަކުގެ ފޯމް",
      "ar": "نموذج القبول 2025"
    },
    "description": {
      "en": "Application form for admission to academic year 2025",
      "dv": "2025 ވަނަ އަހަރަށް ވަނަން ތަކުމަށް ބޭނުންވާ ފޯމް", 
      "ar": "نموذج التقديم للقبول في العام الدراسي 2025"
    },
    "featured": true,
    "file_size": 245760,
    "file_size_formatted": "240 KB",
    "requires_login": false,
    "download_count": 1250,
    "version": "2025.1",
    "expiry_date": "2025-12-31T23:59:59.000000Z",
    "published_at": "2024-12-01T10:00:00.000000Z",
    "category": {
      "id": 1,
      "name": "academic",
      "display_name_en": "Academic",
      "display_name_dv": "ތަޢުލީމީ",
      "display_name_ar": "أكاديمي"
    },
    "file_type": {
      "id": 1,
      "name": "pdf",
      "display_name_en": "PDF Document",
      "display_name_dv": "PDF ދޮކިއުމެންޓް",
      "display_name_ar": "وثيقة PDF",
      "mime_type": "application/pdf"
    },
    "author": {
      "id": 3,
      "name": "Admissions Officer",
      "designation": "Student Services"
    },
    "media": [
      {
        "id": 15,
        "original_name": "admission-form-2025.pdf",
        "file_name": "admission-form-2025-v2025-1.pdf",
        "url": "https://example.com/storage/downloads/admission-form-2025-v2025-1.pdf",
        "size": 245760,
        "mime_type": "application/pdf",
        "collection": "documents",
        "created_at": "2024-12-01T09:45:00.000000Z"
      }
    ],
    "download_url": "https://example.com/api/v1/downloads/1/download",
    "direct_url": "https://example.com/storage/downloads/admission-form-2025-v2025-1.pdf",
    "preview_available": true,
    "file_count": 1,
    "download_stats": {
      "today": 25,
      "this_week": 180,
      "this_month": 750,
      "total": 1250
    },
    "created_at": "2024-12-01T09:30:00.000000Z",
    "updated_at": "2024-12-01T10:00:00.000000Z"
  }
}
```

## Field Notes

### Document Categories
- **Reference**: Links to `download_categories` lookup table
- **Common Types**:
  - `academic` - Forms, syllabi, academic documents
  - `administrative` - Policies, procedures, handbooks
  - `hr` - Employment forms, HR documents
  - `student_services` - Student life, activities, services
  - `financial` - Fee structures, financial forms
  - `legal` - Legal documents, compliance materials
- **Organization**: Helps users find relevant documents quickly
- **Permissions**: Some categories may have access restrictions

### File Type Management
- **Reference**: Links to `download_file_types` lookup table
- **MIME Type Mapping**: Ensures proper file handling and display
- **Common Types**: PDF, Word, Excel, PowerPoint, Image formats
- **Icons**: Each file type can have associated icons
- **Validation**: Ensures uploaded files match expected types
- **Preview Support**: Determines which files can be previewed

### Access Control
- **requires_login**: Boolean flag for authentication requirement
- **Public Downloads**: Accessible without authentication
- **Protected Downloads**: Require user login
- **Role-Based Access**: Can be extended with role-specific restrictions
- **Download Tracking**: All downloads logged for analytics

### Version Management
- **version**: String field for document versioning (e.g., "2025.1", "v1.2")
- **Expiry Dates**: Documents can become obsolete/expired
- **Update Notifications**: Users can be notified of new versions
- **Archive Old Versions**: Previous versions can be maintained

### File Storage and Delivery
- **Spatie MediaLibrary**: Professional file management
- **Secure Storage**: Files stored outside public web root
- **Download URLs**: Controlled access through API endpoints
- **Direct URLs**: For admin/internal use
- **CDN Support**: Can be configured for fast global delivery

### Download Analytics
- **download_count**: Total download counter
- **Granular Statistics**: Daily, weekly, monthly breakdowns (admin view)
- **Popular Downloads**: Most frequently accessed documents
- **Usage Reports**: Analytics for content performance

### File Information
- **file_size**: Size in bytes with formatted display
- **File Metadata**: Original filename, upload timestamp
- **Preview Support**: PDF and image preview capabilities
- **Multiple Files**: Can support multiple file attachments per download

### Featured Downloads
- **Homepage Display**: Featured downloads on homepage
- **Quick Access**: Important documents prominently displayed
- **Rotating Features**: Can rotate featured downloads

### Search and Discovery
- **Category Filtering**: Browse by document type
- **File Type Filtering**: Find specific file formats
- **Text Search**: Search titles and descriptions
- **Date Range**: Find recently uploaded documents
- **Version Search**: Find latest versions of documents

### Bulk Operations
- **Batch Upload**: Upload multiple documents at once
- **Bulk Updates**: Update metadata for multiple documents
- **Archive Operations**: Archive old document versions
- **Export Lists**: Generate download statistics reports

### Authorization
- **Public Downloads**: Anyone can download published public documents
- **Protected Downloads**: Require authentication
- **Upload Permissions**: Controlled document upload access
- **Category Permissions**: Some categories may require special access
- **Version Control**: Authors can update their documents
- **Admin Override**: Full access for document management