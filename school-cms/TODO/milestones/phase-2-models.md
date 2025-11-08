# Phase 2: Models Architecture Fixes

**Related Issue**: #001 - Multilingual Architecture Inconsistency  
**Priority**: 🔴 CRITICAL  
**Status**: 🗄️ **ARCHIVED - SUPERSEDED BY SCHEMA NORMALIZATION**  
**Expected Commits**: 3-4

## Overview
Fix the fundamental architecture conflict where models use both HasTranslations trait and array casting for multilingual fields.

## Milestone 1: Remove Array Casting Conflicts ✅
**Target**: 1 commit  
**Status**: COMPLETED

### Affected Models (8 total):
- [x] `Event` model - No multilingual array casts (only social_media_ids, meta - appropriate)
- [x] `Download` model - Removed `'title' => 'array'`, `'description' => 'array'` casts  
- [x] `Announcement` model - Removed `'title' => 'array'`, `'content' => 'array'`, `'excerpt' => 'array'` casts
- [x] `Activity` model - Removed `'title' => 'array'`, `'description' => 'array'`, `'content' => 'array'` casts
- [x] `News` model - Removed `'title' => 'array'`, `'content' => 'array'`, `'excerpt' => 'array'` casts
- [x] `Page` model - Removed `'title' => 'array'`, `'content' => 'array'`, `'excerpt' => 'array'` casts
- [x] `Gallery` model - No array casts to remove (clean)
- [x] `ActivityPost` model - Removed `'title' => 'array'`, `'content' => 'array'`, `'excerpt' => 'array'` casts

### Tasks:
- [x] Remove conflicting array casts from protected $casts
- [x] Keep HasTranslations trait in all models
- [x] Verify fillable arrays don't include translated fields directly
- [x] Test models still instantiate correctly

## Milestone 2: Fix Event Model Conflicting Mutators ✅
**Target**: 1 commit  
**Status**: COMPLETED  
**Dependencies**: Milestone 1 completed

### Tasks:
- [x] Remove `setTitleAttribute()` mutator from Event model
- [x] Remove `setContentAttribute()` mutator from Event model  
- [x] Remove `setDescriptionAttribute()` mutator from Event model
- [x] Ensure Event model uses HasTranslations methods exclusively
- [x] Update any Event-specific logic that relied on mutators

**Note**: Slug generation logic was removed from mutators. If needed, this should be handled by controllers/factories or a model observer.

## Milestone 3: Add Translatable Field Definitions ✅
**Target**: 1 commit  
**Status**: COMPLETED  
**Dependencies**: Milestones 1-2 completed

### Tasks:
- [x] Add `$translatable = ['title', 'description', 'content']` to Activity
- [x] Add `$translatable = ['title', 'content', 'excerpt']` to Announcement  
- [x] Add `$translatable = ['title', 'description']` to Download
- [x] Add `$translatable = ['title', 'description', 'content']` to Event
- [x] Add `$translatable = ['title', 'content', 'excerpt']` to News
- [x] Add `$translatable = ['title', 'content', 'excerpt']` to Page
- [x] Add `$translatable = ['title', 'description']` to Gallery
- [x] Add `$translatable = ['title', 'content', 'excerpt']` to ActivityPost

**Result**: All 8 models now have proper $translatable field definitions for HasTranslations trait.

## Success Criteria
- [x] No model uses both HasTranslations trait AND array casting
- [x] All models have proper $translatable field definitions
- [x] Event model mutator conflicts resolved
- [x] Models instantiate without errors
- [x] HasTranslations trait methods work on all models

## Phase 2 Status: ✅ COMPLETE
All 3 milestones completed successfully. Models are now properly configured for HasTranslations architecture.

## Commit Messages
1. **Milestone 1**: "🔧 Remove Array Casting from HasTranslations Models - Fix Architecture Conflict"
2. **Milestone 2**: "🔧 Fix Event Model Mutator Conflicts - Use HasTranslations Exclusively"  
3. **Milestone 3**: "✨ Add Translatable Field Definitions - Complete Model Architecture Fix"

---
**Next Phase**: Phase 3 - Factory Fixes (Issue #002)