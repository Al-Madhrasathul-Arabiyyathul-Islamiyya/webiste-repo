# Technical Specification - School CMS Enhanced Architecture

**Document Version**: 2.0  
**Last Updated**: 2025-09-13  
**Status**: Architecture Refinement Phase  
**Institution**: Islamic Arabic School (المدرسة العربية الإسلامية)

## 📋 Document Overview

This document defines the technical architecture for the enhanced School CMS system, focusing on flexible multilingual content management, universal tagging, activity-page associations, and performance-optimized query infrastructure.

**Major Architecture Evolution:**
- **Phase 1 Complete**: ENUM → Normalized lookup tables with multilingual support
- **Phase 2 Active**: Enhanced multilingual validation and universal feature systems
- **Target**: Modern, scalable, performance-optimized educational content management

---

## 🏗️ System Architecture Overview

### **Technology Stack**
```yaml
Backend Framework: Laravel 12
Database Engine: MySQL 8.0+
Authentication: Laravel Sanctum (Stateful Cookies)
Authorization: Laravel Policies + Universal Permission System
Media Processing: Spatie MediaLibrary
Content Translation: Custom HasTranslations trait with database-level optimization
Testing Framework: Pest PHP
Admin Interface: Laravel Filament v4 (transitioning to Nuxt)
Frontend: Nuxt 3 SSR (Separate deployment)
```

### **Core Architecture Principles**
1. **Multilingual-First**: All content supports en/dv/ar with flexible validation
2. **Performance-Optimized**: Database-level locale filtering, efficient queries
3. **Extensible**: Universal traits and services for consistent functionality
4. **SEO-Ready**: Automated meta generation and keyword optimization
5. **Analytics-Enabled**: Built-in tracking for engagement metrics

---

## 🌐 Enhanced Multilingual System

### **Flexible Language Validation**
**Problem Solved**: Previous system forced Dhivehi as mandatory language, limiting content creation flexibility.

**New Approach**: Dynamic validation based on provided languages
```php
// If user provides title in [en, ar], then ALL required fields must have [en, ar]
ValidationRule::create()
    ->requireLanguageConsistency(['title', 'content', 'short_description'])
    ->forLanguages($request->getProvidedLanguages())
```

**Implementation Details:**
- **Form Requests**: Updated with dynamic validation logic
- **Database Queries**: Optimized to load only needed locales
- **API Responses**: Single language for public, multilingual for admin
- **Fallback Logic**: dv → en → any available translation

### **Database-Level Locale Optimization**
**Performance Enhancement**: Reduce translation data transfer by 60-80%

```php
// OLD: Load ALL translations, filter in PHP
$news = News::with('translations')->get();

// NEW: Load only needed locale at database level
$news = News::withTranslationFor('dv')
    ->whereHasTranslation('title', 'dv')
    ->orderByTranslation('title', 'asc', 'dv')
    ->get();
```

**Enhanced Translation Scopes:**
- `scopeWithTranslationFor($locale)`: Load specific locale only
- `scopeWhereHasTranslation($field, $locale)`: Filter by translation existence
- `scopeOrderByTranslation($field, $direction, $locale)`: Sort by translated fields
- `scopeWhereTranslationLike($field, $search, $locale)`: Search within translations

---

## 🏷️ Universal Tagging System

### **HasTags Trait Architecture**
**Objective**: Consistent tagging across all content types for enhanced search and SEO

**Implementation Strategy:**
```php
trait HasTags
{
    // JSON storage for flexibility and performance
    protected $casts = ['tags' => 'array'];
    
    // Automatic SEO keyword generation
    public function getAutoKeywords(): array
    {
        return array_merge(
            ['arabiyya', 'arabiyyaschool', 'almadhrasathularabiyyathulislamiyya'],
            [$this->getContentType()],
            $this->extractTitleKeywords(),
            $this->tags ?? []
        );
    }
    
    // Search integration
    public function scopeWithTag($query, $tag): Builder
    public function scopeWithAnyTags($query, array $tags): Builder
    public function scopeWithAllTags($query, array $tags): Builder
}
```

**Content Types Supporting Tags:**
- News articles
- Events  
- Activities
- Activity Posts
- Downloads
- Galleries
- Announcements

**SEO Integration:**
- Auto-generated keywords for meta tags
- Enhanced search relevance
- Category-specific keyword suggestions

---

## 🎭 Activity-Page Association System

### **Navigation Structure Enhancement**
**Objective**: Enable rich activity pages while maintaining dynamic post streams

**Database Design:**
```sql
-- Add optional page association to activities
ALTER TABLE activities ADD COLUMN page_id BIGINT NULL;
ALTER TABLE activities ADD FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE SET NULL;
```

**Model Relationships:**
```php
// Activity.php
public function page()
{
    return $this->belongsTo(Page::class);
}

// Page.php  
public function activity()
{
    return $this->hasOne(Activity::class);
}
```

**Menu Structure Logic:**
```
Activities (Menu Structure)
├── Uniform Bodies → Scout/Girl Guide/Cadet
│   ├── Scout Overview Page (optional) → Scout Posts
│   └── Girl Guide Overview Page (optional) → Girl Guide Posts
└── Clubs → Science Club/Math Club/...
    ├── Science Club Overview Page (optional) → Science Club Posts
    └── Math Club Overview Page (optional) → Math Club Posts
```

**URL Structure:**
- `/activities/science-club` → Shows overview page + recent posts
- `/activities/science-club/posts` → Full post stream
- `/activities/science-club/posts/latest-project` → Individual post

---

## 🔍 Enhanced Query Infrastructure

### **ContentQueryService Architecture**
**Objective**: Unified, efficient query patterns across all content types

**Service Design:**
```php
class ContentQueryService
{
    public function applyCommonFilters(Builder $query, Request $request, array $config): Builder
    {
        // Locale-specific loading
        if ($config['require_translation']) {
            $query->withTranslationFor(app()->getLocale())
                  ->whereHasTranslation('title', app()->getLocale());
        }
        
        // Search functionality
        if ($request->filled('search')) {
            $query->where(function($q) use ($request, $config) {
                foreach ($config['searchable_fields'] as $field) {
                    $q->orWhereTranslationLike($field, $request->search);
                }
            });
        }
        
        // Sorting with translation support
        $sortBy = $request->get('sort_by', $config['default_sort']);
        if (in_array($sortBy, $config['translatable_fields'])) {
            $query->orderByTranslation($sortBy, $request->get('sort_dir', 'asc'));
        }
        
        return $query;
    }
}
```

**Query Configuration Per Model:**
```php
// NewsController configuration
$config = [
    'searchable_fields' => ['title', 'content', 'short_description'],
    'sortable_fields' => ['published_at', 'created_at', 'title', 'view_count'],
    'filterable_fields' => ['status', 'featured', 'category'],
    'translatable_fields' => ['title', 'content', 'short_description'],
    'require_translation' => true,
];
```

### **Global Search Implementation**
**Endpoint**: `GET /api/v1/search?q=robotics&type=news,events&limit=20`

**Cross-Content Search Logic:**
```php
public function globalSearch(Request $request)
{
    $query = $request->get('q');
    $types = explode(',', $request->get('type', 'news,events,activities'));
    $results = [];
    
    foreach ($types as $type) {
        $model = $this->getModelForType($type);
        $items = $model::search($query)
            ->withTranslationFor(app()->getLocale())
            ->limit($request->get('limit', 5))
            ->get()
            ->map(fn($item) => $this->formatSearchResult($item, $type));
        
        $results[$type] = $items;
    }
    
    return $this->successResponse($results);
}
```

---

## 📊 SEO Meta Generation System

### **Automated SEO Service**
**Objective**: Consistent, optimized meta tags across all content

**Service Implementation:**
```php
class SeoMetaService
{
    private array $baseKeywords = [
        'arabiyya', 
        'arabiyyaschool', 
        'almadhrasathularabiyyathulislamiyya'
    ];
    
    public function generateMetaTags(Model $model): array
    {
        return [
            'title' => $this->generateTitle($model),
            'description' => $this->generateDescription($model),
            'keywords' => $this->generateKeywords($model),
            'og_title' => $this->generateTitle($model),
            'og_description' => $this->generateDescription($model),
            'og_image' => $this->getOgImage($model),
            'canonical_url' => $this->getCanonicalUrl($model),
        ];
    }
    
    private function generateKeywords(Model $model): array
    {
        return array_merge(
            $this->baseKeywords,
            [$model->getContentType()],
            $this->extractTitleKeywords($model),
            $model->tags ?? []
        );
    }
}
```

**Auto-Generated Meta Fields:**
- **Title**: Content title + site name
- **Description**: Short description or auto-generated excerpt
- **Keywords**: Base keywords + content type + title words + custom tags
- **OG Image**: Featured image or site default
- **Canonical URL**: Clean, SEO-friendly URLs

---

## 📈 Analytics & Performance System

### **Engagement Tracking Endpoints**
**Objective**: Track content performance without impacting user experience

**Analytics Endpoints:**
```php
// Increment view count
POST /api/v1/news/{id}/view
POST /api/v1/events/{id}/view
POST /api/v1/activities/{id}/view

// Increment share count  
POST /api/v1/news/{id}/share
POST /api/v1/downloads/{id}/download
```

**Rate Limiting & Validation:**
```php
class ContentAnalyticsService
{
    public function trackView(Model $model, Request $request): void
    {
        // Prevent spam with IP-based rate limiting
        $key = "view:{$model->getMorphClass()}:{$model->id}:{$request->ip()}";
        
        if (!Cache::has($key)) {
            $model->increment('view_count');
            Cache::put($key, true, now()->addMinutes(5));
        }
    }
}
```

### **Performance Optimizations**

**Database Indexes:**
```sql
-- Translation search optimization
CREATE INDEX idx_translations_search ON translations(translatable_type, field, locale, text_content);
CREATE INDEX idx_translations_rich_search ON translations(translatable_type, field, locale, rich_content(255));

-- Tag search optimization  
CREATE INDEX idx_content_tags ON news(tags);
CREATE INDEX idx_activity_tags ON activities(tags);

-- Featured content optimization
CREATE INDEX idx_featured_published ON news(featured, published_at) WHERE featured = 1;
CREATE INDEX idx_event_featured ON events(is_featured, event_start) WHERE is_featured = 1;
```

**Query Optimizations:**
- **Translation Loading**: Only load required locale
- **Featured Content**: Limit to 5 items with optimized queries
- **Search Results**: Use database full-text search where possible
- **Media URLs**: Lazy loading and CDN optimization

---

## 🖼️ Enhanced Media System

### **Query Parameter API Design**
**Objective**: Responsive, optimized media delivery

**Enhanced Media URLs:**
```
# Original file
GET /api/v1/media/123

# Optimized variants
GET /api/v1/media/123?size=thumbnail&format=webp&quality=80
GET /api/v1/media/123?width=800&height=600&crop=center
GET /api/v1/media/123?preset=card_image
```

**Service Implementation:**
```php
class EnhancedMediaService
{
    public function getOptimizedUrl(Media $media, array $params): string
    {
        $conversion = $this->buildConversion($params);
        
        // Check if conversion exists, create if needed
        if (!$media->hasConversion($conversion)) {
            $media->addConversion($conversion)
                ->width($params['width'] ?? 800)
                ->height($params['height'] ?? 600)
                ->format($params['format'] ?? 'webp')
                ->quality($params['quality'] ?? 85)
                ->optimize();
        }
        
        return $media->getUrl($conversion);
    }
    
    public function getResponsiveUrls(Media $media): array
    {
        return [
            'thumbnail' => $this->getOptimizedUrl($media, ['size' => 'thumbnail']),
            'medium' => $this->getOptimizedUrl($media, ['size' => 'medium']),
            'large' => $this->getOptimizedUrl($media, ['size' => 'large']),
            'original' => $media->getUrl(),
        ];
    }
}
```

---

## 🔐 Authentication & Authorization

### **Sanctum Stateful Configuration**
**Decision**: Use stateful cookies instead of JWT for Nuxt SSR compatibility

**Configuration:**
```php
// config/sanctum.php
'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'localhost,school-cms.test,127.0.0.1')),

// CORS configuration for Nuxt frontend
'allowed_origins' => ['http://localhost:3000', 'https://school.mv'],
```

**Authentication Flow:**
1. Nuxt frontend requests CSRF cookie: `GET /sanctum/csrf-cookie`
2. Login with credentials: `POST /api/v1/login`
3. Subsequent requests authenticated via cookies
4. Logout: `POST /api/v1/logout`

### **Enhanced Authorization System**
**Laravel Policies Integration:**
- Resource-specific permissions (Activities, Pages, Downloads)
- Ownership-based access (Authors can manage their content)
- System-level permissions (Super admin, content managers)
- Universal permission service for complex scenarios

---

## 📊 Database Schema Enhancements

### **New Migrations Required**

#### **Tags Support Migration**
```sql
-- Add tags to all content tables
ALTER TABLE news ADD COLUMN tags JSON NULL;
ALTER TABLE events ADD COLUMN tags JSON NULL;
ALTER TABLE activities ADD COLUMN tags JSON NULL;
ALTER TABLE activity_posts ADD COLUMN tags JSON NULL;
ALTER TABLE downloads ADD COLUMN tags JSON NULL;
ALTER TABLE galleries ADD COLUMN tags JSON NULL;
ALTER TABLE announcements ADD COLUMN tags JSON NULL;

-- Create indexes for tag searches
CREATE INDEX idx_news_tags ON news((CAST(tags AS CHAR(255) ARRAY)));
-- Similar indexes for all other tables
```

#### **Activity-Page Association Migration**
```sql
-- Add page relationship to activities
ALTER TABLE activities ADD COLUMN page_id BIGINT UNSIGNED NULL;
ALTER TABLE activities ADD CONSTRAINT fk_activities_page 
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE SET NULL;
```

#### **Enhanced Analytics Migration**
```sql
-- Add analytics fields where missing
ALTER TABLE events ADD COLUMN view_count INT DEFAULT 0;
ALTER TABLE activities ADD COLUMN view_count INT DEFAULT 0;
ALTER TABLE downloads ADD COLUMN download_count INT DEFAULT 0;

-- Create analytics tracking table for detailed metrics
CREATE TABLE content_analytics (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    content_type VARCHAR(255) NOT NULL,
    content_id BIGINT UNSIGNED NOT NULL,
    action_type ENUM('view', 'share', 'download') NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    referrer TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_content_analytics (content_type, content_id, action_type),
    INDEX idx_analytics_created (created_at)
);
```

---

## 🧪 Testing Strategy

### **Enhanced Test Structure**
```
tests/
├── Feature/
│   ├── Api/
│   │   ├── Contract/           # API contract validation
│   │   ├── Multilingual/       # Language validation tests
│   │   ├── Search/            # Search functionality tests
│   │   └── Analytics/         # Analytics tracking tests
│   └── Services/              # Service layer integration tests
├── Unit/
│   ├── Traits/
│   │   ├── HasTranslationsTest.php # Enhanced translation scopes
│   │   └── HasTagsTest.php         # Tagging functionality
│   └── Services/
│       ├── ContentQueryServiceTest.php # Query service tests
│       └── SeoMetaServiceTest.php     # SEO generation tests
```

### **Test-Driven Development Approach**
1. **Write tests first** for each new feature
2. **API contract tests** ensure OpenAPI compliance
3. **Service layer tests** validate business logic
4. **Integration tests** verify end-to-end functionality
5. **Performance tests** validate query optimizations

---

## 🚀 Implementation Phases

### **Phase 2.1: Core Multilingual System (Week 1)**
- [ ] Update Form Requests with flexible validation
- [ ] Implement HasTags trait and database migrations
- [ ] Create Activity-Page association system
- [ ] Enhance HasTranslations with database scopes

### **Phase 2.2: Enhanced Query Infrastructure (Week 2)**  
- [ ] Develop ContentQueryService
- [ ] Implement global search endpoint
- [ ] Add database-level locale filtering
- [ ] Create unified query parameters

### **Phase 2.3: SEO & Analytics Enhancement (Week 3)**
- [ ] Build SeoMetaService for automated generation
- [ ] Implement analytics tracking endpoints
- [ ] Add performance monitoring
- [ ] Create SEO optimization features

### **Phase 2.4: Media & Performance (Week 4)**
- [ ] Enhance media API with query parameters
- [ ] Implement performance optimizations
- [ ] Add responsive image generation
- [ ] Create media CDN integration

---

## 📈 Success Metrics

### **Performance Targets**
- **Translation Query Optimization**: 60-80% reduction in data transfer
- **Search Response Time**: <200ms for typical queries
- **Featured Content Loading**: <100ms for 5 items
- **Media Optimization**: 40% reduction in image file sizes

### **Feature Completeness**
- **Multilingual Support**: 100% of content types support flexible languages
- **Tagging Coverage**: All 7 content types support universal tagging
- **Search Integration**: Global search across all content with type filtering
- **SEO Optimization**: Automated meta generation for all content
- **Analytics Tracking**: Comprehensive engagement metrics

### **Code Quality Metrics**
- **Test Coverage**: >90% for new features
- **API Contract Compliance**: 100% OpenAPI validation
- **Performance Benchmarks**: All queries under performance targets
- **Documentation Coverage**: Complete API and technical documentation

---

## 🔗 Related Documentation

- [API Resource Documentation](./api-resources/) - Detailed endpoint specifications
- [CLAUDE.md](../CLAUDE.md) - Development guide and context
- [Implementation Roadmap](./IMPLEMENTATION_ROADMAP.md) - Detailed project timeline
- [Content Structure Guide](./CONTENT_STRUCTURE.md) - Educational content organization

---

*Document maintained by development team*  
*Last technical review: 2025-09-13*  
*Next review scheduled: 2025-10-01*