<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\ContentPublished;
use App\Http\Requests\Api\News\StoreNewsRequest;
use App\Http\Requests\Api\News\UpdateNewsRequest;
use App\Models\News;
use App\Models\Lookups\ContentStatus;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class NewsController extends BaseController
{
    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}

    public function index(Request $request)
    {
        $this->getLanguageFromRequest($request);
        
        $validator = Validator::make($request->all(), [
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:50',
            'status' => 'in:draft,published',
            'featured' => 'in:true,false,1,0',
            'language' => 'in:dv,ar,en',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = News::with(['author', 'media', 'status', 'newsCategory'])
            ->orderBy('published_at', 'desc');

        // Apply filters
        if ($request->has('status')) {
            if ($request->status === 'published') {
                $query->published();
            } elseif ($request->status === 'draft') {
                $query->draft();
            } elseif ($request->status === 'archived') {
                $query->archived();
            }
        } else {
            $query->published(); // Default to published only
        }

        if ($request->has('featured')) {
            $query->where('featured', $request->boolean('featured'));
        }

        $perPage = $request->get('per_page', 15);
        $news = $query->paginate($perPage);

        return $this->paginatedResponse(
            $news,
            'News retrieved successfully'
        );
    }

    public function show($identifier, Request $request)
    {
        $this->getLanguageFromRequest($request);

        // Check if identifier is numeric (ID) or string (slug)
        if (is_numeric($identifier)) {
            $news = News::with(['author', 'media', 'keywords', 'meta', 'status', 'newsCategory'])
                ->find($identifier);
        } else {
            $news = News::with(['author', 'media', 'keywords', 'meta', 'status', 'newsCategory'])
                ->where('slug', $identifier)
                ->first();
        }

        if (!$news) {
            return $this->notFoundResponse('News article');
        }

        // Check if user can view unpublished content
        if ($news->status && $news->status->name !== 'published') {
            // Only require authorization if user is authenticated
            // Public routes should only show published content
            if (!auth()->check()) {
                return $this->notFoundResponse('News article');
            }
            $this->authorize('view', $news);
        }
        
        return $this->resourceResponse(
            $news,
            'News retrieved successfully'
        );
    }

    public function store(StoreNewsRequest $request)
    {
        $validated = $request->validated();

        DB::beginTransaction();

        try {
            // Find the content status ID
            $statusName = $validated['status'] ?? 'draft';
            $contentStatus = ContentStatus::where('name', $statusName)->first();
            if (!$contentStatus) {
                $contentStatus = ContentStatus::where('name', 'draft')->first();
            }

            $news = News::create([
                'slug' => $validated['slug'],
                'author_id' => auth()->id(),
                'content_status_id' => $contentStatus?->id,
                'news_category_id' => $validated['news_category_id'],
                'featured' => $validated['featured'] ?? false,
                'published_at' => $statusName === 'published' ? now() : null,
            ]);

            // Set translations
            $news->setTranslations('title', $validated['titles']);
            $news->setTranslations('content', $validated['contents']);
            $news->setTranslations('short_description', $validated['short_description']);

            // Add media
            if (isset($validated['media'])) {
                foreach ($validated['media'] as $index => $mediaId) {
                    $collection = $index === 0 ? 'featured' : 'gallery';
                    $news->addMedia($mediaId, $collection, $index);
                }
            }

            // Add keywords
            if (isset($validated['keywords'])) {
                \App\Models\Keyword::addKeywords('news', $news->id, $validated['keywords']);
            }

            // Add meta
            if (isset($validated['meta'])) {
                foreach ($validated['meta'] as $key => $value) {
                    \App\Models\Meta::setMeta($news, $key, $value);
                }
            }

            DB::commit();

            // Fire published event for social media posting
            if ($news->status === 'published') {
                event(new ContentPublished($news));
            }

            return $this->resourceCreatedResponse(
                $news->fresh(['author', 'media', 'keywords', 'meta']),
                'News article created successfully'
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create news article', [$e->getMessage()], 500, 'CREATE_FAILED');
        }
    }

    public function update($id, UpdateNewsRequest $request)
    {
        $news = News::find($id);

        if (!$news) {
            return $this->notFoundResponse('News article');
        }

        $validatedData = $request->validated();

        DB::beginTransaction();

        try {
            $wasPublished = $news->status === 'published';
            // Use $validatedData for the status value itself
            $isBeingPublished = $validatedData['status'] === 'published' && !$wasPublished;

            $news->update([
                // Use $validatedData for actual values, provide a fallback if not present (though validation should cover this)
                'status' => $validatedData['status'] ?? $news->status,
                // For boolean checks where the field might not be present if unchecked
                'featured' => $request->has('featured') ? $request->boolean('featured') : $news->featured,
                'social_media_auto_post' => $request->has('auto_post_social') ? $request->boolean('auto_post_social') : $news->social_media_auto_post,
                'published_at' => $isBeingPublished ? now() : $news->published_at,
            ]);

            // Update translations
            // For checking existence of optional fields, use $request->has()
            if ($request->has('titles')) {
                $news->setTranslations('title', $validatedData['titles']);
            }
            if ($request->has('contents')) {
                $news->setTranslations('content', $validatedData['contents']);
            }
            if ($request->has('short_description')) {
                $news->setTranslations('short_description', $validatedData['short_description']);
            }

            // Update media
            if ($request->has('media')) {
                $news->clearMediaCollection('featured');
                $news->clearMediaCollection('gallery');

                foreach ($validatedData['media'] as $index => $mediaId) {
                    $collection = $index === 0 ? 'featured' : 'gallery';
                    // Assuming addMedia is a custom method or from a package like Spatie Media Library
                    // and it expects an ID or a file. If it expects a file path/object, you'll need
                    // to adjust how media is handled in your request.
                    $news->addMedia($mediaId, $collection, $index);
                }
            }

            // Update keywords
            if ($request->has('keywords')) {
                \App\Models\Keyword::removeKeywords('news', $news->id);
                \App\Models\Keyword::addKeywords('news', $news->id, $validatedData['keywords']);
            }

            // Update meta
            if ($request->has('meta')) {
                foreach ($validatedData['meta'] as $key => $value) {
                    \App\Models\Meta::setMeta($news, $key, $value);
                }
            }

            DB::commit();

            // Fire published event if newly published
            if ($isBeingPublished) {
                event(new ContentPublished($news));
            }

            return $this->resourceResponse(
                $news->fresh(['author', 'media', 'keywords', 'meta']),
                'News updated successfully'
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update news article', [$e->getMessage()], 500, 'UPDATE_FAILED');
        }
    }

    public function destroy($id, Request $request)
    {
        $news = News::find($id);

        if (!$news) {
            return $this->notFoundResponse('News article');
        }

        $this->authorize('delete', $news);

        $news->delete();

        return $this->noContentResponse();
    }

}