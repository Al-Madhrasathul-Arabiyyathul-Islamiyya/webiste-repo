# Architecture Issue #007

## Issue Information
- **Issue #**: 007
- **Title**: Settings Controller and Permissions - Complete Settings Management System
- **Priority**: 🟡 **MEDIUM**
- **Status**: 📝 **OPEN**
- **Assigned**: Claude
- **Created**: 2025-09-08
- **Updated**: 2025-09-08
- **Dependencies**: Requires Issue #006 completion (Settings table/model)

## Problem Description
The Settings model and table exist but lack proper API endpoints, controller management, and permission system integration. Settings management needs to be accessible through admin interface with proper authorization controls.

## Current Implementation
- ✅ Settings table created with multilingual support
- ✅ Setting model with HasTranslations trait
- ✅ Settings seeder with school information
- ❌ No Settings API controller
- ❌ No permission system integration  
- ❌ No admin interface for settings management
- ❌ No API endpoints for settings CRUD operations

## Expected Solution
Create complete Settings management system with API controller, permissions integration, and admin interface support.

## Impact Analysis
- **Affects**: API system, permission management, admin interface
  - New API endpoints for settings management
  - Integration with existing permission system
  - Admin panel settings configuration interface
- **Breaking Changes**: No - New functionality addition
- **Dependencies**: Uses existing UniversalPermissionService architecture

## Implementation Steps
1. [ ] **Create Settings API Controller**
   ```php
   class SettingController extends Controller
   {
       // GET /api/v1/settings/{group} - List settings by group
       // GET /api/v1/settings/{group}/{key} - Get specific setting
       // PUT /api/v1/settings/{group}/{key} - Update setting value
       // POST /api/v1/settings/{group} - Create new setting
       // DELETE /api/v1/settings/{group}/{key} - Delete setting
   }
   ```

2. [ ] **Add Settings Permissions**
   - `settings.view` - View system settings
   - `settings.manage` - Full settings management
   - `settings.school.manage` - School information management
   - `settings.contact.manage` - Contact information management
   - `settings.social.manage` - Social media settings management

3. [ ] **Create Settings Policy**
   ```php
   class SettingPolicy
   {
       public function view(User $user): bool
       public function manage(User $user): bool
       public function manageGroup(User $user, string $group): bool
   }
   ```

4. [ ] **Add API Routes**
   ```php
   Route::prefix('settings')->group(function () {
       Route::get('{group}', [SettingController::class, 'listGroup']);
       Route::get('{group}/{key}', [SettingController::class, 'show']);
       Route::put('{group}/{key}', [SettingController::class, 'update']);
       Route::post('{group}', [SettingController::class, 'store']);
       Route::delete('{group}/{key}', [SettingController::class, 'destroy']);
   });
   ```

5. [ ] **Frontend Integration**
   - Settings management in admin panel
   - Contact page using settings data
   - Footer information from settings
   - School information display

6. [ ] **Validation and Security**
   - Input validation for setting values
   - Sanitization of translatable content
   - Rate limiting for settings updates
   - Audit logging for setting changes

## API Endpoints Required
```
GET    /api/v1/settings/{group}           # List group settings
GET    /api/v1/settings/{group}/{key}     # Get specific setting  
PUT    /api/v1/settings/{group}/{key}     # Update setting value
POST   /api/v1/settings/{group}           # Create new setting
DELETE /api/v1/settings/{group}/{key}     # Delete setting

# Special endpoints
GET    /api/v1/settings/public            # Public settings (contact, school info)
GET    /api/v1/settings/public/{locale}   # Localized public settings
```

## Permission Integration
```php
// Settings permissions with universal permission system
'settings.view'           // View all settings
'settings.manage'         // Full settings management  
'settings.school.manage'  // School information only
'settings.contact.manage' // Contact information only
'settings.social.manage'  // Social media settings only
```

## Example API Responses
```json
GET /api/v1/settings/school
{
  "group": "school",
  "settings": {
    "name": {
      "en": "Al Madhrasathul Arabiyyathul Islamiyya",
      "dv": "އަލް މަދްރަސަތުލް ޢަރަބިއްޔަތުލް އިސްލާމިއްޔާ",
      "ar": "المدرسة العربية الإسلامية"
    },
    "vision": {...},
    "mission": {...}
  }
}

PUT /api/v1/settings/contact/phone
{
  "value": "+960 330-5500"
}
```

## Testing Requirements
- [ ] Settings controller API endpoint tests
- [ ] Permission system integration tests  
- [ ] Multilingual settings update tests
- [ ] Settings policy authorization tests
- [ ] Input validation and security tests
- [ ] Settings seeder integration tests

## Definition of Done
- [ ] SettingController with full CRUD operations
- [ ] Settings permissions integrated with universal system
- [ ] SettingPolicy with proper authorization logic
- [ ] API routes with middleware and validation
- [ ] Tests covering all settings functionality
- [ ] Frontend integration for settings management
- [ ] Documentation for settings API endpoints
- [ ] Audit logging for settings changes

## Example Usage After Implementation
```javascript
// Get school information for contact page
fetch('/api/v1/settings/public/dv')
  .then(response => response.json())
  .then(settings => {
    document.title = settings.school.name;
    document.getElementById('vision').textContent = settings.school.vision;
  });

// Update school vision (admin only)
fetch('/api/v1/settings/school/vision', {
  method: 'PUT',
  body: JSON.stringify({
    'en': 'New vision statement',
    'dv': 'އާ ތަސައްވުރު',
    'ar': 'رؤية جديدة'
  })
});
```

## Notes
- Essential for completing school website functionality
- Integrates with existing permission architecture
- Provides centralized system configuration management
- Supports frontend content management requirements
- Must maintain security for sensitive system settings