<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Activity;
use App\Models\ActivityPost;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ActivityController extends BaseController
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
            'type' => 'in:club,uniform_body',
            'language' => 'in:dv,ar,en',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = Activity::with(['moderators', 'media'])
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

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $perPage = $request->get('per_page', 15);
        $activities = $query->paginate($perPage);

        $data = $this->transformCollection($activities->getCollection());

        $meta = $this->getPaginationMeta($activities);
        
        return $this->successResponse($data, 'Activities retrieved successfully', $meta);
    }

    public function store(Request $request)
    {
        $this->getLanguageFromRequest($request);

        $this->authorize('create', Activity::class);

        $validator = Validator::make($request->all(), [
            'type' => 'required|in:club,uniform_body',
            'status' => 'in:draft,published',
            'slug' => 'nullable|string|max:255|unique:activities,slug',
            'title' => 'required|array',
            'title.dv' => 'nullable|string|max:255',
            'title.ar' => 'nullable|string|max:255',  
            'title.en' => 'nullable|string|max:255',
            'description' => 'nullable|array',
            'description.dv' => 'nullable|string',
            'description.ar' => 'nullable|string',
            'description.en' => 'nullable|string',
            'content' => 'nullable|array',
            'content.dv' => 'nullable|string',
            'content.ar' => 'nullable|string',
            'content.en' => 'nullable|string',
            'media' => 'nullable|array',
            'media.*' => 'file|mimes:jpeg,png,jpg,gif,svg,pdf,doc,docx|max:10240',
            'moderators' => 'nullable|array',
            'moderators.*' => 'integer|exists:users,id',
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
                    $slug = \Illuminate\Support\Str::slug($title) ?: 'activity-' . time();
                } else {
                    $slug = 'activity-' . time();
                }
            }
            
            $activity = Activity::create([
                'type' => $request->type,
                'status' => $request->get('status', 'draft'),
                'slug' => $slug,
                'author_id' => auth()->id(), // Set authenticated user as author
            ]);

            // Set translations
            if ($request->has('title')) {
                $activity->setTranslations('title', $request->title);
            }
            if ($request->has('description')) {
                $activity->setTranslations('description', $request->description);
            }
            if ($request->has('content')) {
                $activity->setTranslations('content', $request->content);
            }

            // Handle media uploads
            if ($request->hasFile('media')) {
                $mediaIds = $this->handleMediaUploads($request->file('media'), $activity);
                $activity->syncMedia($mediaIds);
            }

            // Assign moderators
            if ($request->has('moderators')) {
                $activity->moderators()->sync($request->moderators);
            }

            DB::commit();

            $activity = $activity->load(['moderators', 'media']);

            return $this->successResponse([
                'id' => $activity->id,
                'type' => $activity->type,
                'status' => $activity->status,
                'title' => $activity->title,
                'description' => $activity->description,
                'content' => $activity->content,
                'moderators' => $activity->moderators->map(function ($moderator) {
                    return [
                        'id' => $moderator->id,
                        'name' => $moderator->name,
                        'email' => $moderator->email,
                        'designation' => $moderator->getDesignation(),
                    ];
                }),
                'media' => $activity->getMediaUrls(),
                'created_at' => $activity->created_at,
                'updated_at' => $activity->updated_at,
            ], 'Activity created successfully', null, 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create activity: ' . $e->getMessage(), null, 500);
        }
    }

    public function show(Request $request, Activity $activity)
    {
        $this->getLanguageFromRequest($request);
        
        $activity->load(['moderators', 'media']);

        return $this->resourceResponse($activity, 'Activity retrieved successfully');
    }

    public function update(Request $request, Activity $activity)
    {
        $this->getLanguageFromRequest($request);

        $this->authorize('manageActivity', $activity);

        $validator = Validator::make($request->all(), [
            'type' => 'in:club,uniform_body',
            'status' => 'in:draft,published',
            'slug' => 'nullable|string|max:255|unique:activities,slug,' . $activity->id,
            'title' => 'array',
            'title.dv' => 'nullable|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'description' => 'nullable|array',
            'description.dv' => 'nullable|string',
            'description.ar' => 'nullable|string',
            'description.en' => 'nullable|string',
            'content' => 'nullable|array',
            'content.dv' => 'nullable|string',
            'content.ar' => 'nullable|string',
            'content.en' => 'nullable|string',
            'media' => 'nullable|array',
            'media.*' => 'file|mimes:jpeg,png,jpg,gif,svg,pdf,doc,docx|max:10240',
            'moderators' => 'nullable|array',
            'moderators.*' => 'integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            DB::beginTransaction();

            // Update basic fields
            $activity->update($request->only(['type', 'status', 'slug']));

            // Update translations
            if ($request->has('title')) {
                $activity->setTranslations('title', $request->title);
            }
            if ($request->has('description')) {
                $activity->setTranslations('description', $request->description);
            }
            if ($request->has('content')) {
                $activity->setTranslations('content', $request->content);
            }

            // Handle media uploads
            if ($request->hasFile('media')) {
                $mediaIds = $this->handleMediaUploads($request->file('media'), $activity);
                $activity->syncMedia($mediaIds);
            }

            // Update moderators
            if ($request->has('moderators')) {
                $activity->moderators()->sync($request->moderators);
            }

            DB::commit();

            $activity = $activity->fresh()->load(['moderators', 'media']);

            return $this->successResponse([
                'id' => $activity->id,
                'type' => $activity->type,
                'status' => $activity->status,
                'title' => $activity->title,
                'description' => $activity->description,
                'content' => $activity->content,
                'moderators' => $activity->moderators->map(function ($moderator) {
                    return [
                        'id' => $moderator->id,
                        'name' => $moderator->name,
                        'email' => $moderator->email,
                        'designation' => $moderator->getDesignation(),
                    ];
                }),
                'media' => $activity->getMediaUrls(),
                'created_at' => $activity->created_at,
                'updated_at' => $activity->updated_at,
            ], 'Activity updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update activity: ' . $e->getMessage(), null, 500);
        }
    }

    public function destroy(Activity $activity)
    {
        $this->authorize('delete', $activity);

        try {
            $activity->delete();
            return $this->successResponse(null, 'Activity deleted successfully');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete activity: ' . $e->getMessage(), null, 500);
        }
    }

    // Activity Posts methods
    public function posts(Request $request, Activity $activity)
    {
        $this->getLanguageFromRequest($request);
        
        $validator = Validator::make($request->all(), [
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:50',
            'status' => 'in:draft,published',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = $activity->posts()->with(['media'])
            ->orderBy('created_at', 'desc');

        if ($request->has('status')) {
            if ($request->status === 'published') {
                $query->published();
            } else {
                $query->where('status', $request->status);
            }
        } else {
            $query->published();
        }

        $perPage = $request->get('per_page', 15);
        $posts = $query->paginate($perPage);

        $data = $posts->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'activity_id' => $item->activity_id,
                'status' => $item->status,
                'title' => $item->title,
                'excerpt' => $item->excerpt,
                'content' => $item->content,
                'media' => $item->getMediaUrls(),
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });

        return $this->successResponse($data, 'Activity posts retrieved successfully', [
            'pagination' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ]
        ]);
    }

    public function storePost(Request $request, Activity $activity)
    {
        $this->getLanguageFromRequest($request);

        $this->authorize('createPost', $activity);

        $validator = Validator::make($request->all(), [
            'status' => 'in:draft,published',
            'slug' => 'nullable|string|max:255|unique:activity_posts,slug',
            'title' => 'required|array',
            'title.dv' => 'nullable|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'excerpt' => 'nullable|array',
            'excerpt.dv' => 'nullable|string',
            'excerpt.ar' => 'nullable|string',
            'excerpt.en' => 'nullable|string',
            'content' => 'required|array',
            'content.dv' => 'nullable|string',
            'content.ar' => 'nullable|string',
            'content.en' => 'nullable|string',
            'media' => 'nullable|array',
            'media.*' => 'file|mimes:jpeg,png,jpg,gif,svg,pdf,doc,docx|max:10240',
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
                    $slug = \Illuminate\Support\Str::slug($title) ?: 'post-' . time();
                } else {
                    $slug = 'post-' . time();
                }
            }

            $post = ActivityPost::create([
                'activity_id' => $activity->id,
                'slug' => $slug,
                'title' => $request->title,
                'content' => $request->content,
                'excerpt' => $request->excerpt ?? [],
                'status' => $request->get('status', 'draft'),
                'author_id' => auth()->id(), // Set authenticated user as author
            ]);

            // Handle media uploads
            if ($request->hasFile('media')) {
                $mediaIds = $this->handleMediaUploads($request->file('media'), $post);
                $post->syncMedia($mediaIds);
            }

            DB::commit();

            $post = $post->load(['media']);

            return $this->successResponse([
                'id' => $post->id,
                'activity_id' => $post->activity_id,
                'status' => $post->status,
                'title' => $post->title,
                'excerpt' => $post->excerpt,
                'content' => $post->content,
                'media' => $post->getMediaUrls(),
                'created_at' => $post->created_at,
                'updated_at' => $post->updated_at,
            ], 'Activity post created successfully', null, 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create activity post: ' . $e->getMessage(), null, 500);
        }
    }

    public function showPost(Request $request, Activity $activity, ActivityPost $post)
    {
        $this->getLanguageFromRequest($request);

        if ($post->activity_id !== $activity->id) {
            return $this->errorResponse('Post does not belong to this activity', null, 404);
        }
        
        $post->load(['media']);

        return $this->successResponse([
            'id' => $post->id,
            'activity_id' => $post->activity_id,
            'status' => $post->status,
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'content' => $post->content,
            'media' => $post->getMediaUrls(),
            'activity' => [
                'id' => $activity->id,
                'title' => $activity->title,
                'type' => $activity->type,
            ],
            'created_at' => $post->created_at,
            'updated_at' => $post->updated_at,
        ], 'Activity post retrieved successfully');
    }

    public function updatePost(Request $request, Activity $activity, ActivityPost $post)
    {
        $this->getLanguageFromRequest($request);

        if ($post->activity_id !== $activity->id) {
            return $this->errorResponse('Post does not belong to this activity', null, 404);
        }

        $this->authorize('editPost', [$activity, $post]);

        $validator = Validator::make($request->all(), [
            'status' => 'in:draft,published',
            'slug' => 'nullable|string|max:255|unique:activity_posts,slug,' . $post->id,
            'title' => 'array',
            'title.dv' => 'nullable|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'excerpt' => 'nullable|array',
            'excerpt.dv' => 'nullable|string',
            'excerpt.ar' => 'nullable|string',
            'excerpt.en' => 'nullable|string',
            'content' => 'array',
            'content.dv' => 'nullable|string',
            'content.ar' => 'nullable|string',
            'content.en' => 'nullable|string',
            'media' => 'nullable|array',
            'media.*' => 'file|mimes:jpeg,png,jpg,gif,svg,pdf,doc,docx|max:10240',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            DB::beginTransaction();

            // Update basic fields
            $post->update($request->only(['status', 'slug']));

            // Update translations
            if ($request->has('title')) {
                $post->setTranslations('title', $request->title);
            }
            if ($request->has('excerpt')) {
                $post->setTranslations('excerpt', $request->excerpt);
            }
            if ($request->has('content')) {
                $post->setTranslations('content', $request->content);
            }

            // Handle media uploads
            if ($request->hasFile('media')) {
                $mediaIds = $this->handleMediaUploads($request->file('media'), $post);
                $post->syncMedia($mediaIds);
            }

            DB::commit();

            $post = $post->fresh()->load(['media']);

            return $this->successResponse([
                'id' => $post->id,
                'activity_id' => $post->activity_id,
                'status' => $post->status,
                'title' => $post->title,
                'excerpt' => $post->excerpt,
                'content' => $post->content,
                'media' => $post->getMediaUrls(),
                'created_at' => $post->created_at,
                'updated_at' => $post->updated_at,
            ], 'Activity post updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update activity post: ' . $e->getMessage(), null, 500);
        }
    }

    public function destroyPost(Activity $activity, ActivityPost $post)
    {
        if ($post->activity_id !== $activity->id) {
            return $this->errorResponse('Post does not belong to this activity', null, 404);
        }

        $this->authorize('deletePost', [$activity, $post]);

        try {
            $post->delete();
            return $this->successResponse(null, 'Activity post deleted successfully');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete activity post: ' . $e->getMessage(), null, 500);
        }
    }

}