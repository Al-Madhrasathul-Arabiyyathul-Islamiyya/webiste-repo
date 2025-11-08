<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Gallery;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class GalleryController extends BaseController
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
            'category' => 'in:events,activities,achievements,facilities,graduation',
            'featured' => 'in:true,false,0,1',
            'status' => 'in:draft,published',
            'language' => 'in:dv,ar,en',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = Gallery::with(['media', 'author'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }
        
        if ($request->has('featured')) {
            $query->where('featured', $request->boolean('featured'));
        }
        
        if ($request->has('status')) {
            if ($request->status === 'published') {
                $query->published();
            } else {
                $query->where('status', $request->status);
            }
        } else {
            $query->published(); // Default to published only
        }

        $perPage = $request->get('per_page', 15);
        $galleries = $query->paginate($perPage);

        $data = $galleries->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'slug' => $item->slug,
                'titles' => $item->getTranslations('title'),
                'descriptions' => $item->getTranslations('description'),
                'category' => $item->category,
                'status' => $item->status,
                'is_featured' => $item->featured,
                'image_count' => $item->image_count,
                'cover_image_url' => $item->getFirstMediaUrl('gallery'),
                'view_count' => $item->view_count,
                'download_count' => $item->download_count,
                'event_date' => $item->event_date?->toISOString(),
                'location' => $item->location,
                'photographer' => $item->photographer,
                'created_at' => $item->created_at->toISOString(),
                'updated_at' => $item->updated_at->toISOString(),
            ];
        });

        return $this->successResponse(
            $data,
            'Galleries retrieved successfully',
            $this->getPaginationMeta($galleries)
        );
    }

    public function store(Request $request)
    {
        $this->authorize('create', Gallery::class);
        
        $validator = Validator::make($request->all(), [
            'titles' => 'required|array',
            'titles.dv' => 'required|string|max:255',
            'descriptions' => 'required|array',
            'descriptions.dv' => 'required',
            'category' => 'required|in:events,activities,achievements,facilities,graduation',
            'status' => 'in:draft,published',
            'is_featured' => 'boolean',
            'event_date' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'photographer' => 'nullable|string|max:255',
            'media' => 'array',
            'media.*' => 'integer|exists:media,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        DB::beginTransaction();
        
        try {
            // Generate slug from title
            $title = $request->titles['en'] ?? $request->titles['dv'] ?? $request->titles['ar'] ?? '';
            $slug = \Illuminate\Support\Str::slug($title) ?: 'gallery-' . time();
            
            $gallery = Gallery::create([
                'slug' => $slug,
                'category' => $request->category,
                'status' => $request->get('status', 'draft'),
                'featured' => $request->boolean('is_featured', false),
                'author_id' => auth()->id(),
                'event_date' => $request->event_date ? \Carbon\Carbon::parse($request->event_date) : null,
                'location' => $request->location,
                'photographer' => $request->photographer,
            ]);

            // Set translations
            $gallery->setTranslations('title', $request->titles);
            $gallery->setTranslations('description', $request->descriptions);
            
            // Add media
            if ($request->has('media')) {
                foreach ($request->media as $index => $mediaId) {
                    $gallery->addMedia($mediaId, 'gallery', $index);
                }
            }

            DB::commit();

            return $this->createdResponse(['id' => $gallery->id, 'status' => $gallery->status], 'Gallery created successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create gallery', [$e->getMessage()], 500, 'CREATE_FAILED');
        }
    }

    public function show($identifier, Request $request)
    {
        $this->getLanguageFromRequest($request);
        
        // Try to find by ID first, then by slug
        $gallery = Gallery::where('id', $identifier)->first() 
                ?? Gallery::where('slug', $identifier)->first();
        
        if (!$gallery) {
            return $this->notFoundResponse('Gallery');
        }
        
        if ($gallery->status !== 'published') {
            $this->authorize('view', $gallery);
        }
        
        $gallery->load(['media', 'author']);

        return $this->successResponse([
            'id' => $gallery->id,
            'slug' => $gallery->slug,
            'titles' => $gallery->getTranslations('title'),
            'descriptions' => $gallery->getTranslations('description'),
            'category' => $gallery->category,
            'status' => $gallery->status,
            'is_featured' => $gallery->featured,
            'images' => $gallery->getMedia('gallery')->map(fn($media) => [
                'id' => $media->id,
                'url' => $media->getUrl(),
                'thumbnail_url' => $media->getUrl('thumb'),
                'alt_text' => $media->getCustomProperty('alt_text'),
                'caption' => $media->getCustomProperty('caption'),
                'sort_order' => $media->getCustomProperty('sort_order', 0),
            ]),
            'image_count' => $gallery->image_count,
            'view_count' => $gallery->view_count,
            'download_count' => $gallery->download_count,
            'event_date' => $gallery->event_date?->toISOString(),
            'location' => $gallery->location,
            'photographer' => $gallery->photographer,
            'author' => [
                'id' => $gallery->author->id,
                'name' => $gallery->author->name,
            ],
            'meta' => [
                'title' => $gallery->meta_title,
                'description' => $gallery->meta_description,
                'keywords' => $gallery->keywords,
            ],
            'created_at' => $gallery->created_at->toISOString(),
            'updated_at' => $gallery->updated_at->toISOString(),
        ]);
    }

    public function update($identifier, Request $request)
    {
        // Try to find by ID first, then by slug
        $gallery = Gallery::where('id', $identifier)->first() 
                ?? Gallery::where('slug', $identifier)->first();
        
        if (!$gallery) {
            return $this->notFoundResponse('Gallery');
        }
        
        $this->authorize('update', $gallery);

        $validator = Validator::make($request->all(), [
            'titles' => 'array',
            'descriptions' => 'array', 
            'category' => 'in:events,activities,achievements,facilities,graduation',
            'status' => 'in:draft,published',
            'is_featured' => 'boolean',
            'event_date' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'photographer' => 'nullable|string|max:255',
            'media' => 'array',
            'media.*' => 'integer|exists:media,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        DB::beginTransaction();
        
        try {
            $updateData = [];
            
            if ($request->has('category')) {
                $updateData['category'] = $request->category;
            }
            if ($request->has('status')) {
                $updateData['status'] = $request->status;
            }
            if ($request->has('is_featured')) {
                $updateData['featured'] = $request->boolean('is_featured');
            }
            if ($request->has('event_date')) {
                $updateData['event_date'] = $request->event_date ? \Carbon\Carbon::parse($request->event_date) : null;
            }
            if ($request->has('location')) {
                $updateData['location'] = $request->location;
            }
            if ($request->has('photographer')) {
                $updateData['photographer'] = $request->photographer;
            }
            
            if (!empty($updateData)) {
                $gallery->update($updateData);
            }

            // Update translations
            if ($request->has('titles')) {
                $gallery->setTranslations('title', $request->titles);
            }
            if ($request->has('descriptions')) {
                $gallery->setTranslations('description', $request->descriptions);
            }

            // Update media
            if ($request->has('media')) {
                $gallery->clearMediaCollection('gallery');
                foreach ($request->media as $index => $mediaId) {
                    $gallery->addMedia($mediaId, 'gallery', $index);
                }
            }

            DB::commit();

            return $this->successResponse(['id' => $gallery->id, 'status' => $gallery->status]);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update gallery', [$e->getMessage()], 500, 'UPDATE_FAILED');
        }
    }

    public function destroy($identifier, Request $request)
    {
        // Try to find by ID first, then by slug
        $gallery = Gallery::where('id', $identifier)->first() 
                ?? Gallery::where('slug', $identifier)->first();
        
        if (!$gallery) {
            return $this->notFoundResponse('Gallery');
        }
        
        $this->authorize('delete', $gallery);
        
        $gallery->delete();
        
        return $this->successResponse(null, 'Gallery deleted successfully');
    }

}