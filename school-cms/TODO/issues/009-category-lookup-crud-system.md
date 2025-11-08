# Issue #009: Universal Category/Lookup CRUD System

**Priority**: High  
**Status**: Open  
**Created**: 2025-09-12  

## Summary
Create comprehensive CRUD API endpoints and tests for all category/lookup tables to enable dynamic content management.

## Background
With the completed schema normalization, we have 15+ lookup tables that need CRUD operations for a complete CMS:

### Lookup Tables Requiring CRUD:
- `news_categories` - News categorization
- `activity_types` - Activity categorization
- `gallery_categories` - Gallery categorization  
- `download_categories` - Download categorization
- `page_content_types` - Page categorization
- `event_statuses` - Event status management
- `announcement_priorities` - Priority levels
- `announcement_types` - Announcement categorization
- `audience_types` - Target audience types
- `content_statuses` - Universal content status (draft/published/archived)

## Implementation Plan

### Phase 1: Universal Category Controller Pattern
- [ ] Create `CategoryController` base class with standard CRUD operations
- [ ] Implement multilingual validation (en/dv/ar fields)
- [ ] Add slug generation and uniqueness validation
- [ ] Create standardized API responses

### Phase 2: Individual Category Controllers
- [ ] `NewsCategoriesController` - `/api/v1/news-categories`
- [ ] `ActivityTypesController` - `/api/v1/activity-types`
- [ ] `GalleryCategoriesController` - `/api/v1/gallery-categories`
- [ ] `DownloadCategoriesController` - `/api/v1/download-categories`
- [ ] `PageContentTypesController` - `/api/v1/page-content-types`
- [ ] `EventStatusesController` - `/api/v1/event-statuses`
- [ ] `AnnouncementPrioritiesController` - `/api/v1/announcement-priorities`
- [ ] `AnnouncementTypesController` - `/api/v1/announcement-types`
- [ ] `AudienceTypesController` - `/api/v1/audience-types`

### Phase 3: API Features
- [ ] Standard CRUD operations (GET, POST, PUT, DELETE)
- [ ] Multilingual support validation
- [ ] Slug-based retrieval (`GET /categories/{slug}`)
- [ ] Bulk operations for seeding
- [ ] Proper authorization (admin-only for system categories)

### Phase 4: Testing
- [ ] Feature tests for all category controllers
- [ ] Multilingual validation tests
- [ ] Authorization tests
- [ ] Edge case handling (duplicate names, invalid slugs)

### Phase 5: Admin Panel Integration
- [ ] Filament resources for category management
- [ ] Bulk import/export functionality
- [ ] Category usage tracking (count related content)

## API Structure Example
```
GET    /api/v1/news-categories           # List all categories
POST   /api/v1/news-categories           # Create category
GET    /api/v1/news-categories/{id}      # Get by ID
GET    /api/v1/news-categories/{slug}    # Get by slug  
PUT    /api/v1/news-categories/{id}      # Update category
DELETE /api/v1/news-categories/{id}      # Delete category
```

## Benefits
- ✅ **Dynamic Content Management**: Add/edit categories without deployments
- ✅ **Multilingual Support**: All categories in 3 languages
- ✅ **Consistent API**: Standardized endpoints across all categories
- ✅ **Admin Flexibility**: Full category management through admin panel
- ✅ **Content Organization**: Better content categorization and filtering

## Dependencies
- Completed schema normalization ✅
- Laravel Policies for authorization ✅
- Multilingual validation patterns ✅

## Estimated Time
- **Phase 1-2**: 8-10 hours (Universal pattern + individual controllers)
- **Phase 3-4**: 6-8 hours (API features + comprehensive testing)
- **Phase 5**: 4-6 hours (Admin panel integration)
- **Total**: 18-24 hours

## Notes
This completes the CMS infrastructure, enabling full category management alongside content CRUD operations.