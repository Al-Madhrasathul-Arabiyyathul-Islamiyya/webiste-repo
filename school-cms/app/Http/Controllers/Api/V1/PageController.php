<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Models\Page;
use App\Services\ContentConversionService;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PageController extends BaseController
{
    public function __construct(
        private ContentConversionService $contentConverter,
        private UniversalPermissionService $permissionService
    ) {}

    public function index(Request $request)
    {
        $locale = $request->get('lang', app()->getLocale());
        
        $query = Page::query()
            ->with('author')
            ->where('status', 'published')
            ->orderBy('featured', 'desc')
            ->orderBy('created_at', 'desc');
            
        // Filter by content type
        if ($request->filled('type')) {
            $query->where('content_type', $request->get('type'));
        }
        
        // Filter by featured
        if ($request->filled('featured')) {
            $query->where('featured', $request->boolean('featured'));
        }
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->whereHas('translations', function ($q) use ($search) {
                $q->where('value', 'LIKE', "%{$search}%");
            });
        }
        
        $pages = $query->paginate($request->get('per_page', 15));
        
        $pages->getCollection()->transform(function ($page) use ($locale) {
            return $this->formatPageResponse($page, $locale);
        });
        
        $meta = $this->getPaginationMeta($pages);
        return $this->successResponse($pages->items(), 'Pages retrieved successfully', $meta);
    }

    public function show(Request $request, $identifier)
    {
        $locale = $request->get('lang', app()->getLocale());
        
        // Find by slug or ID
        $page = Page::where('slug', $identifier)
            ->orWhere('id', $identifier)
            ->where('status', 'published')
            ->with('author')
            ->first();
            
        if (!$page) {
            return $this->notFoundResponse('Page');
        }
        
        $response = $this->formatPageResponse($page, $locale, true);
        
        return $this->successResponse($response, 'Page retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Page::class);

        $validated = $request->validate([
            'title' => 'required|array',
            'title.dv' => 'required|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'content' => 'required|array',
            'content.dv' => 'required',
            'content.ar' => 'nullable',
            'content.en' => 'nullable',
            'excerpt' => 'nullable|array',
            'excerpt.dv' => 'nullable|string|max:500',
            'excerpt.ar' => 'nullable|string|max:500',
            'excerpt.en' => 'nullable|string|max:500',
            'slug' => 'required|string|max:255|unique:pages,slug',
            'content_type' => ['required', Rule::in(['institutional', 'general', 'history', 'governance', 'academics', 'policies', 'contact'])],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'featured' => 'boolean',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'keywords' => 'nullable|string|max:255',
        ]);
        
        $page = Page::create([
            ...$validated,
            'author_id' => auth()->id(),
            'featured' => $validated['featured'] ?? false,
        ]);
        
        // Set translations
        foreach (['title', 'content', 'excerpt'] as $field) {
            if (isset($validated[$field]) && is_array($validated[$field])) {
                $page->setTranslations($field, $validated[$field]);
            }
        }
        
        $page->refresh()->load('author');
        $response = $this->formatPageResponse($page, 'dv', true);
        
        return response()->json([
            'status' => 'success',
            'data' => $response,
            'message' => 'Page created successfully'
        ], 201);
    }

    public function update(Request $request, Page $page)
    {
        $this->authorize('update', $page);

        $validated = $request->validate([
            'title' => 'sometimes|required|array',
            'title.dv' => 'required_with:title|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'content' => 'sometimes|required|array',
            'content.dv' => 'required_with:content',
            'content.ar' => 'nullable',
            'content.en' => 'nullable',
            'excerpt' => 'nullable|array',
            'excerpt.dv' => 'nullable|string|max:500',
            'excerpt.ar' => 'nullable|string|max:500',
            'excerpt.en' => 'nullable|string|max:500',
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('pages')->ignore($page->id)],
            'content_type' => ['sometimes', 'required', Rule::in(['institutional', 'general', 'history', 'governance', 'academics', 'policies', 'contact'])],
            'status' => ['sometimes', 'required', Rule::in(['draft', 'published', 'archived'])],
            'featured' => 'boolean',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'keywords' => 'nullable|string|max:255',
        ]);
        
        $page->update($validated);
        
        // Update translations
        foreach (['title', 'content', 'excerpt'] as $field) {
            if (isset($validated[$field]) && is_array($validated[$field])) {
                $page->setTranslations($field, $validated[$field]);
            }
        }
        
        $page->refresh()->load('author');
        $response = $this->formatPageResponse($page, 'dv', true);
        
        return $this->successResponse($response, 'Page updated successfully');
    }

    public function destroy(Page $page)
    {
        $this->authorize('delete', $page);

        try {
            // Clean up resource permissions for this page
            $this->permissionService->cleanupResourcePermissions('page', $page->slug);
            
            $page->delete();
            
            return $this->successResponse(null, 'Page deleted successfully');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete page: ' . $e->getMessage(), null, 500);
        }
    }
    
    private function formatPageResponse(Page $page, string $locale = 'dv', bool $includeContent = false): array
    {
        $response = [
            'id' => $page->id,
            'slug' => $page->slug,
            'title' => $page->getTranslation('title', $locale) ?: $page->getTranslation('title', 'dv'),
            'excerpt' => $page->getTranslation('excerpt', $locale) ?: $page->getTranslation('excerpt', 'dv'),
            'content_type' => $page->content_type,
            'status' => $page->status,
            'featured' => $page->featured,
            'author' => [
                'id' => $page->author?->id,
                'name' => $page->author?->getNameAttribute(),
                'email' => $page->author?->email,
            ],
            'meta' => [
                'title' => $page->meta_title,
                'description' => $page->meta_description,
                'keywords' => $page->keywords ? explode(',', $page->keywords) : [],
            ],
            'created_at' => $page->created_at?->toISOString(),
            'updated_at' => $page->updated_at?->toISOString(),
        ];
        
        if ($includeContent) {
            $content = $page->getTranslation('content', $locale) ?: $page->getTranslation('content', 'dv');
            $response['content'] = $content;
            $response['content_html'] = $this->contentConverter->convertToHtml($content);
        }
        
        return $response;
    }

}
