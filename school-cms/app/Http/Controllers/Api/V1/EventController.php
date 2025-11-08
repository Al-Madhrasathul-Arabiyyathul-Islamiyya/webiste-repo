<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\ContentPublished;
use App\Models\Event;
use App\Services\UniversalPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EventController extends BaseController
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
            'from' => 'date',
            'to' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'month' => 'date_format:Y-m',
            'featured' => 'in:true,false,0,1',
            'upcoming' => 'in:true,false,0,1',
            'status' => 'in:upcoming,ongoing,completed',
            'language' => 'in:dv,ar,en',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        $query = Event::orderBy('event_start', 'asc');

        // Apply filters
        if ($request->has('from') && $request->has('to')) {
            $query->whereBetween('event_start', [$request->from, $request->to]);
        }
        
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('event_start', [$request->start_date, $request->end_date]);
        }
        
        if ($request->has('month')) {
            $month = Carbon::parse($request->month);
            $query->whereYear('event_start', $month->year)
                  ->whereMonth('event_start', $month->month);
        }
        
        if ($request->has('featured')) {
            $query->where('is_featured', $request->boolean('featured'));
        }
        
        if ($request->has('upcoming') && $request->boolean('upcoming')) {
            $query->upcoming();
        }

        if ($request->has('status')) {
            switch ($request->status) {
                case 'upcoming':
                    $query->upcoming();
                    break;
                case 'ongoing':
                    $query->ongoing();
                    break;
                case 'completed':
                    $query->where('event_end', '<', now());
                    break;
            }
        }

        $query->published(); // Only show published events

        $perPage = $request->get('per_page', 15);
        $events = $query->paginate($perPage);

        $data = $events->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'titles' => $item->getTranslations('title'),
                'contents' => $item->getTranslations('description'),
                'start_datetime' => $item->event_start->toISOString(),
                'end_datetime' => $item->event_end->toISOString(),
                'venue' => $item->venue,
                'status' => $item->status,
                'event_status' => $item->event_status,
                'is_all_day' => $item->is_all_day,
                'is_featured' => $item->is_featured,
                'duration' => $item->duration,
                'is_upcoming' => $item->is_upcoming,
                'is_ongoing' => $item->is_ongoing,
                'is_completed' => $item->is_completed,
                'created_at' => $item->created_at->toISOString(),
            ];
        });

        return $this->successResponse(
            $data,
            'Events retrieved successfully',
            $this->getPaginationMeta($events)
        );
    }

    public function show($id, Request $request)
    {
        $this->getLanguageFromRequest($request);

        $event = Event::find($id);

        if (!$event) {
            return $this->notFoundResponse('Event');
        }

        // Check if user can view unpublished events
        if ($event->status !== 'published') {
            $this->authorize('view', $event);
        }

        return $this->successResponse([
            'id' => $event->id,
            'titles' => $event->getTranslations('title'),
            'contents' => $event->getTranslations('description'),
            'start_datetime' => $event->event_start->toISOString(),
            'end_datetime' => $event->event_end->toISOString(),
            'venue' => $event->venue,
            'status' => $event->status,
            'event_status' => $event->event_status,
            'is_all_day' => $event->is_all_day,
            'is_featured' => $event->is_featured,
            'duration' => $event->duration,
            'is_upcoming' => $event->is_upcoming,
            'is_ongoing' => $event->is_ongoing,
            'is_completed' => $event->is_completed,
            'author' => [
                'id' => $event->author->id,
                'name' => $event->author->name,
            ],
            'featured_image_url' => $event->getFirstMediaUrl('featured'),
            'gallery' => $event->getMedia('gallery')->map(fn($media) => [
                'id' => $media->id,
                'url' => $media->getUrl(),
                'thumbnail_url' => $media->getUrl('thumb'),
                'alt_text' => $media->getCustomProperty('alt_text'),
            ]),
            'created_at' => $event->created_at->toISOString(),
            'updated_at' => $event->updated_at->toISOString(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Event::class);

        $validator = Validator::make($request->all(), [
            'titles' => 'required|array',
            'titles.dv' => 'required|string|max:255',
            'contents' => 'required|array',
            'contents.dv' => 'required',
            'start_datetime' => 'required|date',
            'end_datetime' => 'required|date|after:start_datetime',
            'venue' => 'required|string|max:255',
            'status' => 'in:draft,published',
            'auto_post_social' => 'boolean',
            'media' => 'array',
            'media.*' => 'integer|exists:media,id',
        ], [
            'end_datetime.after' => 'The end date must be after start date.'
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        DB::beginTransaction();

        try {
            $startDateTime = Carbon::parse($request->start_datetime);
            $endDateTime = Carbon::parse($request->end_datetime);
            
            // Determine event status based on dates
            $eventStatus = 'upcoming';
            if ($startDateTime->isPast() && $endDateTime->isFuture()) {
                $eventStatus = 'ongoing';
            } elseif ($endDateTime->isPast()) {
                $eventStatus = 'completed';
            }

            // Generate slug from title
            $title = $request->titles['en'] ?? $request->titles['dv'] ?? $request->titles['ar'] ?? '';
            $slug = \Illuminate\Support\Str::slug($title) ?: 'event-' . time();

            $event = Event::create([
                'slug' => $slug,
                'event_start' => $startDateTime,
                'event_end' => $endDateTime,
                'venue' => $request->venue,
                'event_status' => $eventStatus,
                'status' => $request->get('status', 'draft'),
                'author_id' => auth()->id(),
            ]);

            // Set translations
            $event->setTranslations('title', $request->titles);
            $event->setTranslations('description', $request->contents);

            // Add media
            if ($request->has('media')) {
                foreach ($request->media as $index => $mediaId) {
                    $event->addMedia($mediaId, 'gallery', $index);
                }
            }

            DB::commit();

            // Fire published event for social media posting
            if ($event->status === 'published') {
                event(new ContentPublished($event));
            }

            return $this->createdResponse(['id' => $event->id, 'status' => $event->status], 'Event created successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create event', [$e->getMessage()], 500, 'CREATE_FAILED');
        }
    }

    public function update($id, Request $request)
    {
        $event = Event::find($id);

        if (!$event) {
            return $this->notFoundResponse('Event');
        }

        $this->authorize('update', $event);

        $validator = Validator::make($request->all(), [
            'titles' => 'array',
            'contents' => 'array',
            'start_datetime' => 'date',
            'end_datetime' => 'date|after:start_datetime',
            'venue' => 'string|max:255',
            'status' => 'in:draft,published',
            'auto_post_social' => 'boolean',
            'media' => 'array',
            'media.*' => 'integer|exists:media,id',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator);
        }

        DB::beginTransaction();

        try {
            $wasPublished = $event->status === 'published';
            $isBeingPublished = $request->status === 'published' && !$wasPublished;

            $updateData = [];
            
            if ($request->has('start_datetime')) {
                $updateData['event_start'] = Carbon::parse($request->start_datetime);
            }
            if ($request->has('end_datetime')) {
                $updateData['event_end'] = Carbon::parse($request->end_datetime);
            }
            if ($request->has('venue')) {
                $updateData['venue'] = $request->venue;
            }
            if ($request->has('status')) {
                $updateData['status'] = $request->status;
            }
            if ($request->has('auto_post_social')) {
                $updateData['auto_post_social'] = $request->boolean('auto_post_social');
            }

            // Update event status based on new dates if provided
            if (isset($updateData['event_start']) || isset($updateData['event_end'])) {
                $start = $updateData['event_start'] ?? $event->event_start;
                $end = $updateData['event_end'] ?? $event->event_end;
                
                if ($start->isPast() && $end->isFuture()) {
                    $updateData['event_status'] = 'ongoing';
                } elseif ($end->isPast()) {
                    $updateData['event_status'] = 'completed';
                } else {
                    $updateData['event_status'] = 'upcoming';
                }
            }

            if (!empty($updateData)) {
                $event->update($updateData);
            }

            // Update translations
            if ($request->has('titles')) {
                $event->setTranslations('title', $request->titles);
            }
            if ($request->has('contents')) {
                $event->setTranslations('description', $request->contents);
            }

            // Update media
            if ($request->has('media')) {
                $event->clearMediaCollection('gallery');
                foreach ($request->media as $index => $mediaId) {
                    $event->addMedia($mediaId, 'gallery', $index);
                }
            }

            DB::commit();

            // Fire published event if newly published
            if ($isBeingPublished) {
                event(new ContentPublished($event));
            }

            return $this->successResponse(['id' => $event->id, 'status' => $event->status]);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update event', [$e->getMessage()], 500, 'UPDATE_FAILED');
        }
    }

    public function destroy($id, Request $request)
    {
        $event = Event::find($id);

        if (!$event) {
            return $this->notFoundResponse('Event');
        }

        $this->authorize('delete', $event);

        $event->delete();

        return $this->successResponse(null, 'Event deleted successfully');
    }

}