<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class AnnouncementController extends BaseController
{
    public function index(Request $request)
    {
        $this->getLanguageFromRequest($request);
        
        $validator = Validator::make($request->all(), [
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:50',
            'status' => 'in:draft,published,scheduled',
            'type' => 'in:general,academic,administrative,emergency,event',
            'priority' => 'in:low,medium,high,critical',
            'audience' => 'in:all,students,parents,staff',
            'featured' => 'boolean',
            'sticky' => 'boolean',
            'pinned_only' => 'boolean',
            'show_expired' => 'boolean',
            'include_expired' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date|after_or_equal:start_date',
            'language' => 'in:dv,ar,en',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = Announcement::with(['author', 'media'])
            ->orderBy('sticky', 'desc')
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->has('status')) {
            if ($request->status === 'published') {
                $query->published();
            } else {
                $query->where('status', $request->status);
            }
        } else {
            $query->published(); // Default to published only
        }

        // Show active announcements by default (not expired)
        $showExpired = $request->boolean('show_expired') || $request->boolean('include_expired');
        if (!$showExpired) {
            $query->active();
        }

        if ($request->has('type')) {
            $query->byType($request->type);
        }

        if ($request->has('priority')) {
            $query->byPriority($request->priority);
        }

        if ($request->has('audience')) {
            $query->byTargetAudience($request->audience);
        }

        if ($request->has('featured')) {
            $query->featured();
        }

        if ($request->has('sticky')) {
            $query->sticky();
        }

        // Date range filtering
        if ($request->has('start_date')) {
            $query->where('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date')) {
            $query->where('created_at', '<=', $request->end_date . ' 23:59:59');
        }

        // Handle pinned_only parameter with limit (use get() instead of paginate())
        if ($request->boolean('pinned_only')) {
            $query->sticky();
            $announcements = $query->limit(3)->get();
            // Create a paginator-like structure for consistency
            $data = $this->transformCollection($announcements);
            $meta = [
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => $announcements->count(),
                    'total' => $announcements->count(),
                    'last_page' => 1,
                    'from' => $announcements->count() > 0 ? 1 : null,
                    'to' => $announcements->count(),
                    'has_more_pages' => false,
                ]
            ];
            return $this->successResponse($data, 'Announcements retrieved successfully', $meta);
        }

        $perPage = $request->get('per_page', 15);
        $announcements = $query->paginate($perPage);

        $data = $this->transformCollection($announcements->getCollection());

        $meta = $this->getPaginationMeta($announcements);
        
        return $this->successResponse($data, 'Announcements retrieved successfully', $meta);
    }

    public function show(Request $request, Announcement $announcement)
    {
        $this->getLanguageFromRequest($request);
        
        $announcement->load(['author', 'media']);

        return $this->resourceResponse($announcement, 'Announcement retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->getLanguageFromRequest($request);

        $this->authorize('create', Announcement::class);

        $validator = Validator::make($request->all(), [
            'slug' => 'nullable|string|max:255|unique:announcements,slug',
            'priority' => 'required|in:low,medium,high,critical',
            'type' => 'required|in:general,academic,administrative,emergency,event',
            'status' => 'in:draft,published,scheduled',
            'featured' => 'boolean',
            'sticky' => 'boolean',
            'title' => 'required|array',
            'title.dv' => 'nullable|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'content' => 'required|array',
            'content.dv' => 'nullable|string',
            'content.ar' => 'nullable|string',
            'content.en' => 'nullable|string',
            'excerpt' => 'nullable|array',
            'excerpt.dv' => 'nullable|string',
            'excerpt.ar' => 'nullable|string',
            'excerpt.en' => 'nullable|string',
            'published_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after:now',
            'target_audience' => 'required|in:all,students,parents,staff',
            'requires_acknowledgment' => 'boolean',
            'media' => 'nullable|array',
            'media.*' => 'integer|exists:media,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            DB::beginTransaction();

            // Generate slug only if not provided
            $slug = $request->slug;
            if (empty($slug)) {
                if ($request->has('title')) {
                    $title = $request->title['en'] ?? $request->title['dv'] ?? $request->title['ar'] ?? '';
                    $slug = \Illuminate\Support\Str::slug($title) ?: 'announcement-' . time();
                } else {
                    $slug = 'announcement-' . time();
                }
            }

            // Determine status based on published_at date
            $publishedAt = $request->published_at ? now()->parse($request->published_at) : null;
            $status = $request->get('status', 'draft');
            
            // If published_at is in the future, set status to scheduled
            if ($publishedAt && $publishedAt->isFuture()) {
                $status = 'scheduled';
            }

            $announcement = Announcement::create([
                'slug' => $slug,
                'title' => $request->title,
                'content' => $request->content,
                'excerpt' => $request->get('excerpt', []),
                'priority' => $request->priority,
                'type' => $request->type,
                'status' => $status,
                'featured' => $request->boolean('featured', false),
                'sticky' => $request->boolean('sticky', false),
                'author_id' => auth()->id(),
                'published_at' => $publishedAt,
                'expires_at' => $request->expires_at ? now()->parse($request->expires_at) : null,
                'target_audience' => $request->target_audience,
                'requires_acknowledgment' => $request->boolean('requires_acknowledgment', false),
                'view_count' => 0,
                'acknowledgment_count' => 0,
            ]);

            // Add media
            if ($request->has('media')) {
                foreach ($request->media as $index => $mediaId) {
                    $announcement->addMedia($mediaId, 'gallery', $index);
                }
            }

            DB::commit();

            $announcement = $announcement->load(['author', 'media']);

            return $this->resourceCreatedResponse($announcement, 'Announcement created successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create announcement', [$e->getMessage()], 500, 'CREATE_FAILED');
        }
    }

    public function update(Request $request, Announcement $announcement)
    {
        $this->getLanguageFromRequest($request);

        $this->authorize('update', $announcement);

        $validator = Validator::make($request->all(), [
            'slug' => 'nullable|string|max:255|unique:announcements,slug,' . $announcement->id,
            'priority' => 'in:low,medium,high,critical',
            'type' => 'in:general,academic,administrative,emergency,event',
            'status' => 'in:draft,published,scheduled',
            'featured' => 'boolean',
            'sticky' => 'boolean',
            'title' => 'array',
            'title.dv' => 'nullable|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'content' => 'array',
            'content.dv' => 'nullable|string',
            'content.ar' => 'nullable|string',
            'content.en' => 'nullable|string',
            'excerpt' => 'nullable|array',
            'excerpt.dv' => 'nullable|string',
            'excerpt.ar' => 'nullable|string',
            'excerpt.en' => 'nullable|string',
            'published_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after:now',
            'target_audience' => 'in:all,students,parents,staff',
            'requires_acknowledgment' => 'boolean',
            'media' => 'nullable|array',
            'media.*' => 'integer|exists:media,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            DB::beginTransaction();

            // Update basic fields
            $updateData = $request->only([
                'slug', 'priority', 'type', 'status', 'featured', 'sticky',
                'published_at', 'expires_at', 'target_audience', 'requires_acknowledgment'
            ]);

            // Parse dates
            if ($request->has('published_at') && $request->published_at) {
                $updateData['published_at'] = now()->parse($request->published_at);
            }
            if ($request->has('expires_at') && $request->expires_at) {
                $updateData['expires_at'] = now()->parse($request->expires_at);
            }

            $announcement->update($updateData);

            // Update translations
            if ($request->has('title')) {
                $announcement->update(['title' => $request->title]);
            }
            if ($request->has('content')) {
                $announcement->update(['content' => $request->content]);
            }
            if ($request->has('excerpt')) {
                $announcement->update(['excerpt' => $request->excerpt]);
            }

            // Update media
            if ($request->has('media')) {
                $announcement->clearMediaCollection('gallery');
                foreach ($request->media as $index => $mediaId) {
                    $announcement->addMedia($mediaId, 'gallery', $index);
                }
            }

            DB::commit();

            $announcement = $announcement->fresh()->load(['author', 'media']);

            return $this->resourceResponse($announcement, 'Announcement updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update announcement', [$e->getMessage()], 500, 'UPDATE_FAILED');
        }
    }

    public function destroy(Announcement $announcement)
    {
        $this->authorize('delete', $announcement);

        try {
            $announcement->delete();
            return $this->successResponse(null, 'Announcement deleted successfully');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete announcement', [$e->getMessage()], 500, 'DELETE_FAILED');
        }
    }

    public function pin(Announcement $announcement)
    {
        $this->authorize('update', $announcement);

        try {
            $announcement->update(['sticky' => true]);
            return $this->resourceResponse($announcement->load(['author', 'media']), 'Announcement pinned successfully');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to pin announcement', [$e->getMessage()], 500, 'PIN_FAILED');
        }
    }

    public function unpin(Announcement $announcement)
    {
        $this->authorize('update', $announcement);

        try {
            $announcement->update(['sticky' => false]);
            return $this->resourceResponse($announcement->load(['author', 'media']), 'Announcement unpinned successfully');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to unpin announcement', [$e->getMessage()], 500, 'UNPIN_FAILED');
        }
    }
}
