<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContentQueryService
{
    /**
     * Apply common query patterns to Eloquent builder
     */
    public function applyCommonFilters(Builder $query, Request $request, array $config = []): Builder
    {
        $locale = app()->getLocale();
        
        // Default configuration
        $config = array_merge([
            'searchable_fields' => ['title', 'content', 'short_description'],
            'sortable_fields' => ['published_at', 'created_at', 'title'],
            'default_sort' => 'published_at',
            'default_direction' => 'desc',
            'filterable_fields' => ['status', 'featured'],
            'per_page_max' => 50,
            'require_translation' => true,
        ], $config);

        // Apply locale-specific loading
        if ($config['require_translation']) {
            $query->withTranslationFor($locale)
                  ->whereHasTranslation('title', $locale);
        }

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search, $locale, $config) {
                foreach ($config['searchable_fields'] as $field) {
                    $q->orWhereTranslationLike($field, $search, $locale);
                }
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', $config['default_sort']);
        $sortDir = $request->get('sort_dir', $config['default_direction']);
        
        if (in_array($sortBy, $config['sortable_fields'])) {
            if (in_array($sortBy, $config['searchable_fields'])) {
                $query->orderByTranslation($sortBy, $sortDir, $locale);
            } else {
                $query->orderBy($sortBy, $sortDir);
            }
        }

        // Status filtering
        if ($request->filled('status') && in_array('status', $config['filterable_fields'])) {
            $status = $request->status;
            if (method_exists($query->getModel(), 'scope' . ucfirst($status))) {
                $query->{$status}();
            }
        } else {
            // Default to published only for public
            if (method_exists($query->getModel(), 'scopePublished')) {
                $query->published();
            }
        }

        // Featured filtering
        if ($request->filled('featured') && in_array('featured', $config['filterable_fields'])) {
            $query->where('featured', $request->boolean('featured'));
        }

        return $query;
    }

    /**
     * Validate common query parameters
     */
    public function validateQueryParams(Request $request, array $additionalRules = []): array
    {
        $rules = array_merge([
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:50',
            'search' => 'string|max:255',
            'sort_by' => 'string|in:published_at,created_at,title,view_count',
            'sort_dir' => 'string|in:asc,desc',
            'status' => 'in:draft,published,archived',
            'featured' => 'boolean',
            'language' => 'in:dv,ar,en',
        ], $additionalRules);

        return Validator::make($request->all(), $rules)->validate();
    }

    /**
     * Apply category-specific filtering
     */
    public function applyCategoryFilter(Builder $query, Request $request, string $categoryRelation): Builder
    {
        if ($request->filled('category')) {
            $query->whereHas($categoryRelation, function($q) use ($request) {
                $q->where('slug', $request->category)
                  ->orWhere('name', $request->category);
            });
        }

        return $query;
    }

    /**
     * Apply date range filtering
     */
    public function applyDateFilter(Builder $query, Request $request, string $dateField = 'published_at'): Builder
    {
        if ($request->filled('date_from')) {
            $query->where($dateField, '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where($dateField, '<=', $request->date_to);
        }

        return $query;
    }

    /**
     * Apply author filtering
     */
    public function applyAuthorFilter(Builder $query, Request $request): Builder
    {
        if ($request->filled('author')) {
            $query->whereHas('author', function($q) use ($request) {
                $q->where('id', $request->author)
                  ->orWhere('name', 'like', '%' . $request->author . '%');
            });
        }

        return $query;
    }
}