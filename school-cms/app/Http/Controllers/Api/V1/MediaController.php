<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Media;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;

class MediaController extends BaseController
{
    public function __construct(
        private UniversalPermissionService $permissionService
    ) {}
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:50',
            'type' => 'in:image,document',
            'collection' => 'in:news,gallery,downloads',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = Media::orderBy('created_at', 'desc');

        if ($request->has('type')) {
            $query->byType($request->type);
        }

        if ($request->has('collection')) {
            $query->whereHas('mediables', function ($q) use ($request) {
                $q->where('collection', $request->collection);
            });
        }

        $perPage = $request->get('per_page', 15);
        $media = $query->paginate($perPage);

        $data = $media->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'url' => $item->url,
                'thumbnail_url' => $item->thumbnail_url,
                'original_name' => $item->original_name,
                'file_size' => $item->file_size,
                'file_size_human' => $item->file_size_human,
                'mime_type' => $item->mime_type,
                'media_type' => $item->media_type,
                'alt_text' => $item->alt_text,
                'description' => $item->description,
                'meta' => $item->meta,
                'created_at' => $item->created_at->toISOString(),
            ];
        });

        return $this->successResponse(
            $data,
            'Media files retrieved successfully',
            $this->getPaginationMeta($media)
        );
    }

    public function show($id, Request $request)
    {
        $media = Media::find($id);

        if (!$media) {
            return $this->notFoundResponse('Media');
        }

        return $this->successResponse([
            'id' => $media->id,
            'url' => $media->url,
            'thumbnail_url' => $media->thumbnail_url,
            'file_path' => $media->file_path,
            'original_name' => $media->original_name,
            'file_size' => $media->file_size,
            'file_size_human' => $media->file_size_human,
            'mime_type' => $media->mime_type,
            'media_type' => $media->media_type,
            'alt_text' => $media->alt_text,
            'description' => $media->description,
            'meta' => $media->meta,
            'created_at' => $media->created_at->toISOString(),
            'updated_at' => $media->updated_at->toISOString(),
            'attachments' => $media->attachedTo()->get()->map(function ($attachment) {
                return [
                    'content_type' => $attachment->mediable_type,
                    'content_id' => $attachment->mediable_id,
                    'collection' => $attachment->collection,
                ];
            }),
        ], 'Media file retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', 'media');

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:' . (config('media.max_file_size.document') / 1024),
            'type' => 'required|in:image,document',
            'collection' => 'in:news,gallery,downloads',
            'meta' => 'array',
            'meta.alt_text' => 'array',
            'meta.description' => 'array',
            'meta.compression' => 'array',
            'meta.compression.quality' => 'integer|min:1|max:100',
            'meta.compression.max_width' => 'integer|max:2000',
            'meta.compression.max_height' => 'integer|max:2000',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        try {
            $file = $request->file('file');
            $type = $request->type;
            $collection = $request->get('collection', 'default');

            // Validate file type
            $allowedTypes = config("media.allowed_types.{$type}", []);
            if (!in_array($file->getMimeType(), $allowedTypes)) {
                return $this->errorResponse(
                    'File type not allowed for ' . $type,
                    ['allowed_types' => $allowedTypes],
                    400,
                    'INVALID_FILE_TYPE'
                );
            }

            // Check file size
            $maxSize = config("media.max_file_size.{$type}");
            if ($file->getSize() > $maxSize) {
                return $this->errorResponse(
                    'File size exceeds maximum allowed size',
                    ['max_size' => $maxSize, 'file_size' => $file->getSize()],
                    413,
                    'FILE_TOO_LARGE'
                );
            }

            // Generate file paths
            $pathStructure = config("media.path_structure.{$collection}", 'uploads/');
            $pathStructure = str_replace(
                ['{year}', '{month}'],
                [now()->year, now()->format('m')],
                $pathStructure
            );

            $filename = uniqid() . '_' . $file->getClientOriginalName();
            $filePath = $pathStructure . $filename;

            // Store file
            $file->storeAs('public/' . dirname($filePath), basename($filePath));

            $media = Media::create([
                'file_path' => $filePath,
                'original_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'media_type' => $type,
                'meta' => $request->get('meta', []),
            ]);

            // Process image if needed
            if ($type === 'image') {
                $this->processImage($media, $request);
            }

            return $this->createdResponse([
                'id' => $media->id,
                'url' => $media->url,
                'thumbnail_url' => $media->thumbnail_url,
                'media_type' => $media->media_type,
                'file_size' => $media->file_size,
                'file_size_human' => $media->file_size_human,
            ], 'Media file uploaded successfully');

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to upload file',
                [$e->getMessage()],
                500,
                'UPLOAD_FAILED'
            );
        }
    }

    protected function processImage($media, $request)
    {
        $fullPath = storage_path('app/public/' . $media->file_path);
        
        if (!file_exists($fullPath)) {
            return;
        }

        $config = config('media.image_optimization');
        $thumbnailConfig = config('media.thumbnails');

        try {
            // Create image instance
            $image = Image::make($fullPath);
            $originalWidth = $image->width();
            $originalHeight = $image->height();

            // Resize if too large
            if ($originalWidth > $config['max_width'] || $originalHeight > $config['max_height']) {
                $image->resize($config['max_width'], $config['max_height'], function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            }

            // Apply compression and optimization
            if ($config['strip_exif']) {
                // Strip EXIF data is handled automatically by Intervention Image
            }

            // Save optimized version
            $image->save($fullPath, $config['quality']);

            // Generate thumbnail
            $thumbnailPath = $this->generateThumbnail($media, $image, $thumbnailConfig);
            $media->update(['thumbnail_path' => $thumbnailPath]);

            // Generate WebP version if enabled
            if ($config['generate_webp']) {
                $webpPath = str_replace(pathinfo($fullPath, PATHINFO_EXTENSION), 'webp', $fullPath);
                $image->save($webpPath, $config['quality'], 'webp');
            }

            // Update meta with image dimensions
            $meta = $media->meta ?? [];
            $meta['dimensions'] = [
                'width' => $image->width(),
                'height' => $image->height(),
                'original_width' => $originalWidth,
                'original_height' => $originalHeight,
            ];
            $media->update(['meta' => $meta]);

        } catch (\Exception $e) {
            \Log::error('Image processing failed: ' . $e->getMessage());
        }
    }

    protected function generateThumbnail($media, $image, $config)
    {
        $thumbnailPath = str_replace(
            basename($media->file_path),
            'thumb_' . basename($media->file_path),
            $media->file_path
        );

        $fullThumbnailPath = storage_path('app/public/' . $thumbnailPath);

        // Create thumbnail directory if it doesn't exist
        $thumbnailDir = dirname($fullThumbnailPath);
        if (!file_exists($thumbnailDir)) {
            mkdir($thumbnailDir, 0755, true);
        }

        // Generate thumbnail
        $thumbnail = clone $image;
        $thumbnail->fit($config['medium'][0], $config['medium'][1]);
        $thumbnail->save($fullThumbnailPath, config('media.image_optimization.quality'));

        return $thumbnailPath;
    }

    public function update($id, Request $request)
    {
        $this->authorize('update', 'media');

        $media = Media::find($id);

        if (!$media) {
            return $this->notFoundResponse('Media');
        }

        $validator = Validator::make($request->all(), [
            'meta' => 'array',
            'meta.alt_text' => 'array',
            'meta.description' => 'array',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $meta = array_merge($media->meta ?? [], $request->get('meta', []));
        $media->update(['meta' => $meta]);

        return $this->successResponse([
            'id' => $media->id,
            'meta' => $media->meta,
            'updated_at' => $media->updated_at->toISOString(),
        ], 'Media file updated successfully');
    }

    public function destroy($id, Request $request)
    {
        $this->authorize('delete', 'media');

        $media = Media::find($id);

        if (!$media) {
            return $this->notFoundResponse('Media');
        }

        // Delete physical files
        if (Storage::disk('public')->exists($media->file_path)) {
            Storage::disk('public')->delete($media->file_path);
        }

        if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        // Delete database record
        $media->delete();

        return $this->successResponse(null, 'Media deleted successfully');
    }

}