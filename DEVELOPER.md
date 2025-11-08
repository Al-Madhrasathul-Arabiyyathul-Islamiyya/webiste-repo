# 🔧 Developer Documentation - School CMS Laravel 12

This document provides technical implementation details for developers working on the Al Madhrasathul Arabiyyathul Islamiyya School Content Management System.

## 📚 Table of Contents

- [Tech Stack](#tech-stack)
- [Architecture Overview](#architecture-overview)
- [Installation Guide](#installation-guide)
- [Database Schema](#database-schema)
- [API Documentation](#api-documentation)
- [Features Implementation](#features-implementation)
- [Social Media Integration](#social-media-integration)
- [Deployment](#deployment)
- [Testing](#testing)

---

## 🛠 Tech Stack

### Backend
- **Laravel 12** (PHP 8.2+)
- **MySQL 8.0+** with utf8mb4 charset
- **Laravel Sanctum** for API authentication
- **Spatie Laravel Permissions** for RBAC
- **Spatie Laravel Translatable** for multilingual content
- **Laravel Scout + TNTSearch** for full-text search
- **Laravel Octane** for performance (optional)

### Social Media Integration
- **Abraham TwitterOAuth** for Twitter/X API
- **Facebook Graph SDK** for Facebook API
- **Queue-based posting** with retry mechanism

### Media Management
- **Intervention Image** for image processing
- **WebP conversion** and thumbnail generation
- **Local storage** with public symlinks

### Package Dependencies
```json
{
  "laravel/framework": "^12.0",
  "laravel/sanctum": "^4.0",
  "spatie/laravel-permission": "^6.0",
  "spatie/laravel-translatable": "^6.8",
  "abraham/twitteroauth": "^6.1",
  "facebook/graph-sdk": "^5.7",
  "intervention/image": "^3.5",
  "laravel/scout": "^10.10"
}
```

---

## 🏗 Architecture Overview

### MVC Structure
```
app/
├── Http/Controllers/Api/V1/     # RESTful API controllers
├── Models/                      # Eloquent models with relationships
├── Services/                    # Business logic services
│   └── SocialMedia/            # Social media posting services
├── Events/                     # Laravel events
├── Listeners/                  # Event listeners
├── Traits/                     # Reusable model traits
│   ├── HasTranslations.php     # Multilingual content support
│   └── HasMedia.php           # Media attachment support
└── Providers/                  # Service providers
```

### Key Design Patterns
- **Repository Pattern** via Eloquent models
- **Event-Driven Architecture** for social media posting
- **Polymorphic Relationships** for flexible media/meta/translations
- **Trait-Based Functionality** for reusable model features

---

## 🚀 Installation Guide

### System Requirements
- PHP 8.2+ with extensions: mbstring, pdo_mysql, gd, imagick
- MySQL 8.0+ or MariaDB 10.4+
- Composer 2.0+
- Node.js 18+ and NPM (for asset compilation)

### Installation Steps

1. **Clone and Install Dependencies**
```bash
git clone [repository-url]
cd school-cms
composer install
npm install
```

2. **Environment Configuration**
```bash
cp .env.example .env
php artisan key:generate
```

3. **Database Setup**
```bash
# Create database with utf8mb4 charset
mysql -u root -p -e "CREATE DATABASE school_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Run migrations
php artisan migrate

# Seed initial data (roles, permissions, sample content)
php artisan db:seed
```

4. **Storage Setup**
```bash
php artisan storage:link
mkdir -p storage/app/temp
chmod -R 755 storage bootstrap/cache
```

5. **Asset Compilation**
```bash
npm run build
```

### Environment Variables

#### Core Configuration
```env
APP_NAME="School CMS"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
APP_LOCALE=dv
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=school_cms
DB_USERNAME=your_username
DB_PASSWORD=your_password
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
```

#### Google OAuth Setup
```env
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URI=${APP_URL}/api/v1/auth/google/callback
```

#### Social Media APIs
```env
# Twitter/X API
TWITTER_CONSUMER_KEY=your_twitter_consumer_key
TWITTER_CONSUMER_SECRET=your_twitter_consumer_secret
TWITTER_ACCESS_TOKEN=your_access_token
TWITTER_ACCESS_TOKEN_SECRET=your_access_token_secret
TWITTER_BEARER_TOKEN=your_bearer_token

# Facebook API
FACEBOOK_APP_ID=your_facebook_app_id
FACEBOOK_APP_SECRET=your_facebook_app_secret
FACEBOOK_PAGE_ACCESS_TOKEN=your_page_access_token
FACEBOOK_PAGE_ID=your_page_id
```

---

## 📊 Database Schema

### Core Tables

#### Users & Permissions
- `users` - Staff user accounts with multilingual names
- `roles` - RBAC roles (admin, editor, author, moderator)
- `permissions` - Granular permissions
- `model_has_roles` & `role_has_permissions` - Spatie permission tables

#### Content Tables
- `news` - News articles with social media tracking
- `events` - School events with datetime fields
- `activities` - Student clubs and uniform bodies
- `activity_posts` - Posts by specific activities
- `galleries` - Photo gallery collections
- `downloads` - Document downloads with categories
- `pages` - Static/CMS pages with templates
- `announcements` - School announcements

#### Supporting Tables
- `media` - File storage with metadata
- `mediables` - Polymorphic media relationships
- `translations` - Multilingual content storage (JSON for rich text)
- `keywords` - SEO keywords per language
- `meta` - Flexible metadata storage
- `settings` - System configuration

### Key Relationships
```php
// Example: News model relationships
public function author() { return $this->belongsTo(User::class, 'author_id'); }
public function media() { return $this->morphToMany(Media::class, 'mediable'); }
public function translations() { return $this->morphMany(Translation::class, 'translatable'); }
```

---

## 🔗 API Documentation

### Authentication Flow
1. **Google OAuth** - Exchange Google token for API token
2. **Sanctum Tokens** - JWT-like tokens with expiration
3. **Permission Checks** - Role-based access control

### API Structure
```
GET /api/v1/news                    # Public: List published news
POST /api/v1/news                   # Auth: Create news (requires permission)
GET /api/v1/news/{id}              # Public: Show news detail
PUT /api/v1/news/{id}              # Auth: Update news
DELETE /api/v1/news/{id}           # Auth: Delete news

# Similar patterns for events, activities, galleries, etc.
```

### Response Format
```json
{
  "status": "success",
  "data": { /* response data */ },
  "meta": {
    "pagination": { /* pagination info */ },
    "language": "dv"
  }
}
```

### Error Responses
```json
{
  "status": "error", 
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The given data was invalid",
    "details": { /* validation errors */ }
  }
}
```

---

## ✨ Features Implementation

### Multilingual Content
Uses custom `HasTranslations` trait with polymorphic `translations` table:

```php
// Setting translations
$news->setTranslations('title', [
    'dv' => 'ޚަބަރު ހެޑްލައިން',
    'ar' => 'عنوان الخبر', 
    'en' => 'News Headline'
]);

// Getting localized content with fallback
$title = $news->getLocalizedContent('title'); // Uses app locale
```

### Rich Text Editor Support
Stores content as JSON (Lexical format) in `translations.rich_content`:
```json
{
  "root": {
    "children": [
      {
        "type": "paragraph",
        "children": [{"type": "text", "text": "Content here"}]
      }
    ]
  }
}
```

### Media Management
Polymorphic media system with collections:
```php
// Add media to content
$news->addMedia($mediaId, 'featured', 0);
$news->addMedia($mediaId, 'gallery', 1);

// Get media by collection
$featuredImage = $news->getFirstMedia('featured');
$galleryImages = $news->getMedia('gallery');
```

### Search Implementation
Full-text search using Laravel Scout + TNTSearch:
```php
// Make models searchable
use Laravel\Scout\Searchable;

public function toSearchableArray()
{
    return [
        'title_dv' => $this->getTranslation('title', 'dv'),
        'title_ar' => $this->getTranslation('title', 'ar'),
        'title_en' => $this->getTranslation('title', 'en'),
        'content_dv' => strip_tags($this->getTranslation('content', 'dv')),
        // ... other searchable fields
    ];
}
```

---

## 📱 Social Media Integration

### Architecture
- **Event-Driven**: `ContentPublished` event triggers social media posting
- **Queue-Based**: Uses Laravel queues with retry mechanism
- **Platform Services**: Separate service classes for Twitter/Facebook

### Implementation Flow
```php
// 1. Content published
event(new ContentPublished($news));

// 2. Listener handles social media posting
class PostToSocialMedia implements ShouldQueue
{
    public function handle(ContentPublished $event)
    {
        $results = $this->socialMediaManager->postContent($event->content);
        // Store results back to content model
        $event->content->update(['social_media_posts' => $results]);
    }
}
```

### Content Formatting
Automatic formatting per platform:
- **Twitter**: 280 char limit, hashtags, media up to 4 images
- **Facebook**: 2000 char limit, link preview, single main image

### Error Handling
- **Graceful failure**: Website works even if social media APIs are down
- **Retry mechanism**: Failed posts retry with exponential backoff
- **Logging**: All social media activities logged for debugging

---

## 🚀 Deployment

### Shared Hosting Configuration
```apache
# .htaccess in public_html
RewriteEngine On
RewriteRule ^(.*)$ public/$1 [L]

# Point document root to Laravel's public directory
```

### Environment Setup
```bash
# Set proper permissions
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Cron Job Setup
```bash
# Add to crontab for queue processing and scheduled tasks
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
* * * * * cd /path/to/project && php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

### Performance Optimization
- **Octane**: Use with Swoole for high performance
- **Redis**: For caching and sessions
- **Image Optimization**: Automatic WebP conversion
- **Database Indexing**: Proper indexes on searchable/sortable fields

---

## 🧪 Testing

### Test Structure
```bash
# Feature tests for API endpoints
tests/Feature/Api/V1/
├── NewsControllerTest.php
├── EventControllerTest.php
├── AuthControllerTest.php
└── MediaControllerTest.php

# Unit tests for services
tests/Unit/
├── SocialMediaManagerTest.php
├── ContentFormatterTest.php
└── TranslationTraitTest.php
```

### Running Tests
```bash
# Run all tests
php artisan test

# Run with coverage
php artisan test --coverage

# Run specific test suite
php artisan test --filter=NewsControllerTest
```

### Test Database
```env
# Use separate test database
DB_CONNECTION_TEST=mysql
DB_DATABASE_TEST=school_cms_test
```

---

## 🔍 Debugging & Monitoring

### Log Channels
- **social_media**: Social media posting logs
- **translations**: Multilingual content issues
- **media**: File upload/processing logs

### Performance Monitoring
```php
// Add to AppServiceProvider for query monitoring
if (app()->environment('local')) {
    DB::listen(function ($query) {
        if ($query->time > 100) { // Log slow queries
            Log::warning('Slow Query', [
                'sql' => $query->sql,
                'time' => $query->time
            ]);
        }
    });
}
```

---

## 📋 Development Guidelines

### Code Standards
- **PSR-12** coding standard
- **Laravel conventions** for naming and structure
- **Type hints** for all method parameters and returns
- **DocBlocks** for complex methods

### Git Workflow
```bash
# Feature branch workflow
git checkout -b feature/news-management
# ... make changes
git commit -m "Add news CRUD functionality"
git push origin feature/news-management
# ... create pull request
```

### Security Checklist
- ✅ CSRF protection on all forms
- ✅ SQL injection prevention via Eloquent
- ✅ XSS prevention via Blade escaping
- ✅ File upload validation
- ✅ Rate limiting on API endpoints
- ✅ Permission checks on all protected routes

---

## 🔧 Customization Guide

### Adding New Content Types
1. Create migration for new table
2. Create Eloquent model with traits
3. Add API controller following existing patterns
4. Add routes and permissions
5. Update social media formatter if needed

### Adding New Languages
1. Add language to `config/app.php` supported_locales
2. Update validation rules to include new language
3. Add translation files in `resources/lang/`
4. Update social media hashtags configuration

### Extending Social Media Platforms
1. Create new platform service in `Services/SocialMedia/Platforms/`
2. Implement required interface methods
3. Add platform configuration
4. Register in `SocialMediaManager`

---

**For questions or issues, refer to the inline code documentation or contact the development team.**