# Architecture Issue #001

## Issue Information
- **Issue #**: 001
- **Title**: Multilingual Architecture Inconsistency - HasTranslations vs Array Casting Conflict
- **Priority**: 🔴 **CRITICAL**  
- **Status**: 🗄️ **ARCHIVED - COMPLETED**
- **Assigned**: Claude
- **Created**: 2025-09-08
- **Updated**: 2025-09-08


## Note on the completion: The DB shema was overhauled and refactored. Factories, models, traits were also refactored.

## Problem Description
Eight models in the system use both `HasTranslations` trait AND array casting for multilingual fields, creating data storage conflicts. This causes tests to pass while multilingual functionality remains broken.

## Current Implementation
Models simultaneously:
1. Use `HasTranslations` trait (stores data in `translations` table)
2. Cast fields as `array` (expects JSON storage in model table)
3. Factories generate array data that doesn't match trait expectations

## Expected Solution  
Use `HasTranslations` trait exclusively for multilingual content, removing array casting conflicts and updating factories to use trait methods.

## Impact Analysis
- **Affects**: 8 Models + 8 Factories + Multiple Test Files
  - `Event`, `Download`, `Announcement`, `Activity`
  - `News`, `Page`, `Gallery`, `ActivityPost`
  - Corresponding factory files
  - API tests that depend on multilingual data
- **Breaking Changes**: Yes - Factory data structure changes
- **Dependencies**: None

## Implementation Steps
1. [x] **Milestone 1**: Remove array casting from all affected models
2. [x] **Milestone 2**: Fix Event model conflicting mutators  
3. [x] **Milestone 3**: Add proper `$translatable` field definitions
4. [x] **Milestone 4**: Convert factories to use HasTranslations methods
5. [x] **Milestone 5**: Update factory states and methods
6. [x] **Milestone 6**: Verify database schema consistency
7. [x] **Milestone 7**: Fix failing tests due to architecture changes
8. [x] **Milestone 8**: Add comprehensive multilingual tests

## Testing Requirements
- [ ] All existing API tests continue to pass
- [ ] Multilingual functionality actually works (not just passes tests)
- [ ] Factory-generated data is properly stored in translations table
- [ ] Translation fallback mechanisms work correctly
- [ ] Rich content (Lexical) vs simple text handling works

## Definition of Done
- [ ] No models use both HasTranslations AND array casting
- [ ] All factories generate data using HasTranslations methods
- [ ] Tests pass AND multilingual functionality works
- [ ] Documentation updated in CLAUDE.md
- [ ] Architecture decision documented

## Notes
- This issue was identified when false test pass claims were discovered
- Tests were passing because they weren't actually testing multilingual functionality
- HasTranslations is preferred over JSON fields for rich content support (Lexical editor)
- This affects the school's trilingual content (English, Dhivehi, Arabic)