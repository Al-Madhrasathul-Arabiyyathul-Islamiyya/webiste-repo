<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Model;

class ApiResourceResponse implements Responsable
{
    protected Model $resource;
    protected string $message;
    protected int $statusCode;
    protected ?array $additionalData;

    public function __construct(
        Model $resource,
        string $message,
        int $statusCode = 200,
        ?array $additionalData = null
    ) {
        $this->resource = $resource;
        $this->message = $message;
        $this->statusCode = $statusCode;
        $this->additionalData = $additionalData;
    }

    public function toResponse($request): JsonResponse
    {
        $data = $this->transformResource($this->resource);
        
        if ($this->additionalData) {
            $data = array_merge($data, $this->additionalData);
        }

        $apiResponse = new ApiResponse('success', $data, $this->message, $this->additionalData, null, $this->statusCode);
        return $apiResponse->toResponse($request);
    }

    protected function transformResource(Model $resource): array
    {
        $data = [
            'id' => $resource->id,
            'created_at' => $resource->created_at?->toISOString(),
            'updated_at' => $resource->updated_at?->toISOString(),
        ];

        // Handle multilingual content
        if (method_exists($resource, 'getTranslatableFields')) {
            foreach ($resource->getTranslatableFields() as $field) {
                $data[$field] = $resource->$field;
            }
        }

        // Handle specific model types
        switch (get_class($resource)) {
            case 'App\Models\News':
                return $this->transformNews($resource, $data);
                
            case 'App\Models\Event':
                return $this->transformEvent($resource, $data);
                
            case 'App\Models\Activity':
                return $this->transformActivity($resource, $data);
                
            case 'App\Models\Announcement':
                return $this->transformAnnouncement($resource, $data);
                
            case 'App\Models\Gallery':
                return $this->transformGallery($resource, $data);
                
            case 'App\Models\Download':
                return $this->transformDownload($resource, $data);
                
            case 'App\Models\Page':
                return $this->transformPage($resource, $data);
            case 'App\Models\User':
                return $this->transformUser($resource, $data);
                
            default:
                return array_merge($data, $resource->toArray());
        }
    }

    protected function transformUser($user, array $baseData): array
    {
        $nameData = $user->name;
        $designationData = $user->designation;

        return array_merge($baseData, [
            'email' => $user->email,
            'status' => $user->is_active ? 'active' : 'inactive',
            'name_dv' => $nameData['dv'] ?? null,
            'name_ar' => $nameData['ar'] ?? null,
            'name_en' => $nameData['en'] ?? null,
            'designation_dv' => $designationData['dv'] ?? null,
            'designation_ar' => $designationData['ar'] ?? null,
            'designation_en' => $designationData['en'] ?? null,
            'google_id' => $user->google_id,
            'roles' => $user->roles->map(fn($role) => [
                'id' => $role->id,
                'name' => $role->name,
            ]),
            'permissions' => $user->getAllPermissions()->map(fn($permission) => $permission->name),
        ]);
    }

    protected function transformNews($news, array $baseData): array
    {
        return array_merge($baseData, [
            'slug' => $news->slug,
            'titles' => $news->getTranslations('title'), // Full multilingual object
            'contents' => $news->getTranslations('content'), // Full multilingual object
            'short_description' => $news->getTranslations('short_description'), // Full multilingual object
            'featured' => $news->featured,
            'status' => $news->status ? $news->status->name : null,
            'category' => $news->newsCategory ? [
                'id' => $news->newsCategory->id,
                'name' => $news->newsCategory->name,
                'display_name_en' => $news->newsCategory->display_name_en,
                'display_name_dv' => $news->newsCategory->display_name_dv,
                'display_name_ar' => $news->newsCategory->display_name_ar,
            ] : null,
            'published_at' => $news->published_at?->toISOString(),
            'view_count' => $news->view_count,
            'author' => $news->author ? [
                'id' => $news->author->id,
                'name' => $news->author->name,
                'designation' => $news->author->getDesignation(),
            ] : null,
            'media' => $news->getMediaUrls() ?? [],
            'keywords' => $news->keywords ?? [],
            'meta' => [
                'og_image' => null, // TODO: Implement OG image logic
                'meta_description' => $news->summary ?? null,
            ],
        ]);
    }

    protected function transformEvent($event, array $baseData): array
    {
        return array_merge($baseData, [
            'slug' => $event->slug,
            'type' => $event->type,
            'status' => $event->status,
            'featured' => $event->featured,
            'title' => $event->title,
            'description' => $event->description,
            'start_date' => $event->start_date?->toISOString(),
            'end_date' => $event->end_date?->toISOString(),
            'location' => $event->location,
            'capacity' => $event->capacity,
            'registration_required' => $event->registration_required,
            'view_count' => $event->view_count,
            'organizer' => $event->organizer ? [
                'id' => $event->organizer->id,
                'name' => $event->organizer->name,
                'designation' => $event->organizer->getDesignation(),
            ] : null,
            'media' => $event->getMediaUrls(),
        ]);
    }

    protected function transformActivity($activity, array $baseData): array
    {
        return array_merge($baseData, [
            'slug' => $activity->slug,
            'type' => $activity->type,
            'status' => $activity->status,
            'featured' => $activity->featured,
            'title' => $activity->title,
            'description' => $activity->description,
            'content' => $activity->content,
            'moderators' => $activity->moderators ? $activity->moderators->map(function ($moderator) {
                return [
                    'id' => $moderator->id,
                    'name' => $moderator->name,
                    'email' => $moderator->email,
                    'designation' => $moderator->getDesignation(),
                ];
            }) : [],
            'posts_count' => method_exists($activity, 'posts') ? $activity->posts()->published()->count() : 0,
            'recent_posts' => method_exists($activity, 'posts') ? $activity->posts()->published()->latest()->take(5)->get()->map(function ($post) {
                return [
                    'id' => $post->id,
                    'title' => $post->title,
                    'excerpt' => $post->excerpt,
                    'created_at' => $post->created_at?->toISOString(),
                ];
            }) : [],
            'media' => $activity->getMediaUrls(),
        ]);
    }

    protected function transformAnnouncement($announcement, array $baseData): array
    {
        return array_merge($baseData, [
            'slug' => $announcement->slug,
            'priority' => $announcement->priority,
            'type' => $announcement->type,
            'status' => $announcement->status,
            'featured' => $announcement->featured,
            'sticky' => $announcement->sticky,
            'title' => $announcement->title,
            'content' => $announcement->content,
            'published_at' => $announcement->published_at?->toISOString(),
            'expires_at' => $announcement->expires_at?->toISOString(),
            'target_audience' => $announcement->target_audience,
            'requires_acknowledgment' => $announcement->requires_acknowledgment,
            'view_count' => $announcement->view_count,
            'acknowledgment_count' => $announcement->acknowledgment_count,
            'is_expired' => $announcement->expires_at ? $announcement->expires_at->isPast() : false,
            'is_pinned' => $announcement->sticky,
            'author' => $announcement->author ? [
                'id' => $announcement->author->id,
                'name' => $announcement->author->name,
                'designation' => $announcement->author->getDesignation(),
            ] : null,
            'media' => $announcement->getMediaUrls(),
        ]);
    }

    protected function transformGallery($gallery, array $baseData): array
    {
        return array_merge($baseData, [
            'slug' => $gallery->slug,
            'type' => $gallery->type,
            'status' => $gallery->status,
            'featured' => $gallery->featured,
            'title' => $gallery->title,
            'description' => $gallery->description,
            'date_taken' => $gallery->date_taken?->toISOString(),
            'location' => $gallery->location,
            'photographer' => $gallery->photographer,
            'view_count' => $gallery->view_count,
            'created_by' => $gallery->createdBy ? [
                'id' => $gallery->createdBy->id,
                'name' => $gallery->createdBy->name,
                'designation' => $gallery->createdBy->getDesignation(),
            ] : null,
            'media' => $gallery->getMediaUrls(),
            'media_count' => $gallery->media_count ?? 0,
        ]);
    }

    protected function transformDownload($download, array $baseData): array
    {
        // Translatable fields are handled generically now
        return array_merge($baseData, [
            'slug' => $download->slug,
            'category' => $download->category,
            'status' => $download->status,
            'featured' => $download->featured,
            'file_size' => $download->file_size,
            'file_type' => $download->file_type,
            'download_count' => $download->download_count,
            'requires_login' => $download->requires_login,
            'version' => $download->version,
            'expiry_date' => $download->expiry_date?->toISOString(),
            'author' => $download->author ? [
                'id' => $download->author->id,
                'name' => $download->author->name,
            ] : null,
            'file_url' => $download->file_url,
            'media' => $download->getMediaUrls(),
            'file_count' => $download->media->count(),
        ]);
    }

    protected function transformPage($page, array $baseData): array
    {
        return array_merge($baseData, [
            'slug' => $page->slug,
            'type' => $page->type,
            'status' => $page->status,
            'title' => $page->title,
            'content' => $page->content,
            'template' => $page->template,
            'sort_order' => $page->sort_order,
            'is_featured' => $page->is_featured,
            'show_in_menu' => $page->show_in_menu,
            'parent_id' => $page->parent_id,
            'author' => $page->author ? [
                'id' => $page->author->id,
                'name' => $page->author->name,
                'designation' => $page->author->getDesignation(),
            ] : null,
            'media' => $page->getMediaUrls(),
            'children' => $page->children->map(fn($child) => [
                'id' => $child->id,
                'slug' => $child->slug,
                'title' => $child->title,
                'sort_order' => $child->sort_order,
            ]),
        ]);
    }

    public static function make(
        Model $resource,
        string $message,
        int $statusCode = 200,
        ?array $additionalData = null
    ): self {
        return new self($resource, $message, $statusCode, $additionalData);
    }

    public static function created(
        Model $resource,
        string $message = 'Resource created successfully',
        ?array $additionalData = null
    ): self {
        return new self($resource, $message, 201, $additionalData);
    }
}
