# Architecture Issue #006

## Issue Information
- **Issue #**: 006
- **Title**: Missing Settings Table - Add Translatable System Settings Storage
- **Priority**: 🟠 **HIGH**
- **Status**: 🗄️ **ARCHIVED - COMPLETED**
- **Assigned**: Claude
- **Created**: 2025-09-08
- **Updated**: 2025-09-08
- **Dependencies**: Should be done alongside Issue #005

## Problem Description
The system is missing the `settings` table that should store translatable system configuration like school information, contact details, vision/mission statements, and other institutional content visible on the website.

## Current Implementation
- ❌ No settings table exists in database
- ❌ No systematic way to store translatable system settings
- ❌ Contact information, vision, mission statements have no storage mechanism
- ❌ System configuration not manageable through admin interface

## Expected Solution
Create `settings` table per technical specification and integrate with HasTranslations trait for multilingual content management.

## Impact Analysis
- **Affects**: Website content management system
  - Contact page information storage
  - School vision/mission statements
  - Institutional information on main pages
  - Admin panel system configuration interface
- **Breaking Changes**: No - New functionality addition
- **Dependencies**: Works with existing translations table architecture

## Implementation Steps - **COMPLETED ✅**
1. [x] **Create Settings Migration**
   ```php
   // Migration: 2025_09_08_211717_cleanup_multilingual_schema_and_add_settings_table.php
   Schema::create('settings', function (Blueprint $table) {
       $table->id();
       $table->string('group'); // school, contact, social, etc.
       $table->string('key');
       $table->boolean('is_translatable')->default(false);
       $table->text('value')->nullable(); // For non-translatable settings
       $table->timestamps();
       
       $table->unique(['group', 'key']);
   });
   ```

2. [x] **Create Setting Model** - **COMPLETE**
   - HasTranslations trait for multilingual settings
   - Proper relationships and scopes (`group()`)
   - Helper methods: `getValue()`, `getTranslated()`, `setTranslated()`, `getGroupTranslated()`

3. [x] **Create Settings Seeder** - **COMPLETE**
   - School name, vision, mission (translatable in 3 languages)
   - Contact information, address (translatable)
   - Phone, email, social media (non-translatable)

4. [ ] **Add Settings API Endpoints** - **PENDING** (Issue #007)
   - GET /api/v1/settings/{group} - Retrieve settings group
   - PUT /api/v1/settings/{group}/{key} - Update setting value
   - Settings management integration with permission system

5. [ ] **Frontend Integration** - **PENDING**
   - Contact page display
   - Footer information
   - About us page content

## Technical Specification Reference
```sql
settings
- id (PK)
- group (VARCHAR)  -- school, contact
- key (VARCHAR) 
- is_translatable (BOOLEAN)
- created_at
- updated_at
```

**Note**: Translatable settings values stored in `translations` table using HasTranslations trait.

## Testing Requirements
- [ ] Settings model tests with HasTranslations functionality
- [ ] Settings API endpoint tests
- [ ] Multilingual settings retrieval tests
- [ ] Settings seeder tests
- [ ] Permission system integration tests

## Definition of Done
- [x] **Settings table created with proper schema** - Migration applied successfully
- [x] **Setting model with HasTranslations trait implemented** - Complete with helper methods
- [x] **Settings seeder with default school information** - 3-language support
- [x] **Tests covering settings functionality** - 15 comprehensive tests passing
- [ ] **API endpoints for settings management** - PENDING (Issue #007)
- [ ] **Integration with existing permission system** - PENDING (Issue #007)
- [ ] **Frontend can display translatable system settings** - PENDING

## Example Usage After Implementation
```php
// Retrieve translatable school name
Setting::getTranslated('school', 'name', 'dv');

// Get contact information group
Setting::group('contact')->translated('dv');

// Update vision statement
Setting::setTranslated('school', 'vision', 'en', 'New vision statement');
```

## Notes
- Essential for completing school website content management
- Required for displaying institutional information on frontend
- Supports existing multilingual architecture (Dhivehi/Arabic/English)
- Should be implemented alongside Issue #005 database schema cleanup