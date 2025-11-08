<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Download;
use App\Models\Media;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Http\Traits\ApiResponses;

class DownloadController extends BaseController
{
    use ApiResponses;

    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}
    public function index(Request $request)
    {
        $language = $this->getLanguageFromRequest($request);
        
        $validator = Validator::make($request->all(), [
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:50',
            'status' => 'in:draft,published',
            'category' => 'in:hr,administration,academic',
            'language' => 'in:dv,ar,en',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = Download::with(['media'])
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

        if ($request->has('category')) {
            $query->byCategory($request->category);
        }

        $perPage = $request->get('per_page', 15);
        $downloads = $query->paginate($perPage);

        $data = $downloads->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'status' => $item->status,
                'category' => $item->category,
                'title' => $item->title,
                'description' => $item->description,
                'download_count' => $item->download_count,
                'media' => $item->getMediaUrls(),
                'file_count' => $item->media->count(),
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });

        return $this->successResponse($data, null, [
            'pagination' => [
                'current_page' => $downloads->currentPage(),
                'last_page' => $downloads->lastPage(),
                'per_page' => $downloads->perPage(),
                'total' => $downloads->total(),
            ],
            'language' => $language,
        ]);
    }

    public function store(Request $request)
    {
        $this->getLanguageFromRequest($request);

        // Check category-specific permissions for download creation
        $category = $request->get('category');
        if ($category) {
            $this->authorize('createInCategory', [Download::class, $category]);
        } else {
            $this->authorize('create', Download::class);
        }

        $validator = Validator::make($request->all(), [
            'category' => 'required|in:hr,administration,academic',
            'status' => 'in:draft,published',
            'title' => 'required|array',
            'title.dv' => 'nullable|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'description' => 'nullable|array',
            'description.dv' => 'nullable|string',
            'description.ar' => 'nullable|string',
            'description.en' => 'nullable|string',
            'media' => 'required|array|min:1',
            'media.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,rar|max:51200', // 50MB max
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            DB::beginTransaction();

            // Generate slug from title
            $title = $request->title['en'] ?? $request->title['dv'] ?? $request->title['ar'] ?? 'download';
            $slug = \Illuminate\Support\Str::slug($title) ?: 'download-' . time();

            $download = Download::create([
                'slug' => $slug,
                'title' => $request->title,
                'description' => $request->get('description', []),
                'category' => $request->category,
                'status' => $request->get('status', 'draft'),
                'download_count' => 0,
                'author_id' => auth()->id(),
                'file_size' => 0, // Will be calculated from uploaded files
                'file_type' => 'pdf', // Default, will be updated from first uploaded file
                'file_url' => '', // Will be updated from first uploaded file
                'requires_login' => false,
                'featured' => false,
            ]);

            // Handle media uploads
            if ($request->hasFile('media')) {
                $totalSize = 0;
                $firstFileType = null;
                
                foreach ($request->file('media') as $index => $file) {
                    $filePath = $file->store('downloads', 'public');
                    $totalSize += $file->getSize();
                    
                    if ($index === 0) {
                        $firstFileType = pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);
                    }
                    
                    $media = Media::create([
                        'mediable_type' => Download::class,
                        'mediable_id' => $download->id,
                        'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'disk' => 'public',
                        'size' => $file->getSize(),
                        'collection_name' => 'gallery',
                        'custom_properties' => ['path' => $filePath],
                        'manipulations' => [],
                        'generated_conversions' => [],
                        'responsive_images' => [],
                    ]);
                    $download->addMedia($media->id, 'gallery', $index);
                }
                
                // Update download with calculated values from first uploaded file
                $firstMedia = $download->media()->first();
                $firstFileUrl = $firstMedia ? $firstMedia->custom_properties['path'] ?? '' : '';
                
                $download->update([
                    'file_size' => $totalSize,
                    'file_type' => $firstFileType ?: 'pdf',
                    'file_url' => $firstFileUrl,
                ]);
            }

            DB::commit();

            $download = $download->load(['media']);

            return $this->resourceCreatedResponse($download->load(['media']), 'Download created successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create download', [$e->getMessage()], 500, 'CREATE_FAILED');
        }
    }

    public function show(Request $request, Download $download)
    {
        $this->getLanguageFromRequest($request);
        
        return $this->resourceResponse($download->load(['media']), 'Download retrieved successfully');
    }

    public function update(Request $request, Download $download)
    {
        $this->getLanguageFromRequest($request);

        $this->authorize('editInCategory', $download);

        $validator = Validator::make($request->all(), [
            'category' => 'in:hr,administration,academic',
            'status' => 'in:draft,published',
            'title' => 'array',
            'title.dv' => 'nullable|string|max:255',
            'title.ar' => 'nullable|string|max:255',
            'title.en' => 'nullable|string|max:255',
            'description' => 'nullable|array',
            'description.dv' => 'nullable|string',
            'description.ar' => 'nullable|string',
            'description.en' => 'nullable|string',
            'media' => 'nullable|array',
            'media.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,rar|max:51200',
            'remove_media' => 'nullable|array',
            'remove_media.*' => 'integer|exists:media,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            DB::beginTransaction();

            // Update basic fields
            $download->update($request->only(['category', 'status']));

            // Update translations
            if ($request->has('title')) {
                $download->update(['title' => $request->title]);
            }
            if ($request->has('description')) {
                $download->update(['description' => $request->description]);
            }

            // Handle new media uploads
            if ($request->hasFile('media')) {
                $maxOrder = $download->mediables()->max('sort_order') ?? 0;
                foreach ($request->file('media') as $index => $file) {
                    $filePath = $file->store('downloads', 'public');
                    $media = Media::create([
                        'mediable_type' => Download::class,
                        'mediable_id' => $download->id,
                        'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'disk' => 'public',
                        'size' => $file->getSize(),
                        'collection_name' => 'gallery',
                        'custom_properties' => ['path' => $filePath],
                        'manipulations' => [],
                        'generated_conversions' => [],
                        'responsive_images' => [],
                    ]);
                    $download->addMedia($media->id, 'gallery', $maxOrder + $index + 1);
                }
            }

            // Remove specified media
            if ($request->has('remove_media')) {
                $download->media()->detach($request->remove_media);
            }

            DB::commit();

            $download = $download->fresh()->load(['media']);

            return $this->resourceResponse($download, 'Download updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update download', [$e->getMessage()], 500, 'UPDATE_FAILED');
        }
    }

    public function destroy(Download $download)
    {
        $this->authorize('deleteInCategory', $download);

        try {
            // Clean up resource permissions for this download
            $this->permissionService->cleanupResourcePermissions('download', $download->category);
            
            $download->delete();
            return response()->noContent();
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete download', [$e->getMessage()], 500, 'DELETE_FAILED');
        }
    }

    // Special method to track downloads
    public function trackDownload(Request $request, Download $download)
    {
        $validator = Validator::make($request->all(), [
            'media_id' => 'required|integer|exists:media,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            // Verify the media belongs to this download
            $media = $download->media()->find($request->media_id);
            if (!$media) {
                return $this->errorResponse('Media not found for this download', null, 404, 'NOT_FOUND');
            }

            // Increment download count
            $download->incrementDownloadCount();

            return $this->successResponse([
                'download_url' => $media->custom_properties['path'] ?? '',
                'filename' => $media->file_name,
                'new_download_count' => $download->fresh()->download_count,
            ], 'Download tracked successfully');

        } catch (\Exception $e) {
            return $this->errorResponse('Failed to track download', [$e->getMessage()], 500, 'TRACK_FAILED');
        }
    }

}
