# Architecture Issue #002

## Issue Information
- **Issue #**: 002
- **Title**: Factory Translation Data Mismatch - Arrays vs HasTranslations Methods
- **Priority**: 🟠 **HIGH**
- **Status**: 🗄️ **ARCHIVED - COMPLETED**
- **Assigned**: Claude  
- **Created**: 2025-09-08
- **Updated**: 2025-09-08
- **Dependencies**: Requires Issue #001 completion

## Note on the completion: The DB shema was overhauled and refactored. Factories, models, traits were also refactored.

## Problem Description
All model factories generate multilingual data as arrays (e.g., `'title' => ['en' => '...', 'dv' => '...']`) but models expect data to be stored using HasTranslations trait methods in the `translations` table.

## Current Implementation
```php
// Factory generates this:
'title' => [
    'en' => 'English Title',
    'dv' => 'Dhivehi Title', 
    'ar' => 'Arabic Title'
]

// But HasTranslations trait expects:
$model->setTranslation('title', 'en', 'English Title');
$model->setTranslation('title', 'dv', 'Dhivehi Title');
$model->setTranslation('title', 'ar', 'Arabic Title');
```

## Expected Solution
Convert all factories to use HasTranslations trait methods via factory callbacks, ensuring data is properly stored in the translations table.

## Impact Analysis
- **Affects**: 8 Factory files
  - `ActivityFactory`, `AnnouncementFactory`, `DownloadFactory`
  - `EventFactory`, `NewsFactory`, `PageFactory` 
  - `GalleryFactory`, `ActivityPostFactory`
- **Breaking Changes**: Yes - Test data structure changes
- **Dependencies**: Issue #001 (model fixes must be completed first)

## Implementation Steps
1. [ ] Analyze current factory multilingual field generation
2. [ ] Create factory callback pattern for HasTranslations
3. [ ] Convert ActivityFactory to use HasTranslations methods
4. [ ] Convert AnnouncementFactory to use HasTranslations methods  
5. [ ] Convert DownloadFactory to use HasTranslations methods
6. [ ] Convert EventFactory to use HasTranslations methods
7. [ ] Convert remaining factories (News, Page, Gallery, ActivityPost)
8. [ ] Update factory states to work with new pattern
9. [ ] Test factory-generated data integrity

## Testing Requirements
- [ ] Factory-generated models have translations in translations table
- [ ] Factory states (published(), featured(), etc.) still work
- [ ] Multilingual content is accessible via trait methods
- [ ] Tests using factories continue to pass

## Definition of Done
- [ ] All factories use HasTranslations methods instead of array data
- [ ] Factory-generated translations are stored in translations table
- [ ] Factory states and methods work with new architecture
- [ ] Multilingual data is properly accessible in tests
- [ ] No array-based multilingual data generation remains

## Notes
- This must be done after model fixes (Issue #001) are complete
- Need to verify rich content vs simple text handling in factories
- Factory callbacks will be used to set translations after model creation