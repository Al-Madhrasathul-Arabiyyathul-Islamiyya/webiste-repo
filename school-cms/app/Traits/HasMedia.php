<?php

namespace App\Traits;

use App\Models\Media;
use App\Models\Mediable;

trait HasMedia
{
    public function mediables()
    {
        return $this->morphMany(Mediable::class, 'mediable');
    }

    public function media()
    {
        return $this->morphToMany(Media::class, 'mediable', 'mediables')
            ->withPivot(['collection', 'sort_order'])
            ->orderBy('pivot_sort_order');
    }

    public function getMedia($collection = 'default')
    {
        return $this->media()->wherePivot('collection', $collection)->get();
    }

    public function getFirstMedia($collection = 'default')
    {
        return $this->getMedia($collection)->first();
    }

    public function getFirstMediaUrl($collection = 'default', $default = '')
    {
        $media = $this->getFirstMedia($collection);
        return $media ? $media->url : $default;
    }

    public function addMedia($mediaId, $collection = 'default', $sortOrder = 0)
    {
        return $this->mediables()->create([
            'media_id' => $mediaId,
            'collection' => $collection,
            'sort_order' => $sortOrder,
        ]);
    }

    public function syncMedia($mediaIds, $collection = 'default')
    {
        // Remove existing media for this collection
        $this->mediables()->where('collection', $collection)->delete();
        
        // Add new media
        foreach ($mediaIds as $index => $mediaId) {
            $this->addMedia($mediaId, $collection, $index);
        }
    }

    public function removeMedia($mediaId, $collection = null)
    {
        $query = $this->mediables()->where('media_id', $mediaId);
        
        if ($collection) {
            $query->where('collection', $collection);
        }
        
        return $query->delete();
    }

    public function clearMediaCollection($collection = 'default')
    {
        return $this->mediables()->where('collection', $collection)->delete();
    }

    public function hasMedia($collection = 'default')
    {
        return $this->getMedia($collection)->isNotEmpty();
    }

    // Accessor for featured image URL
    public function getFeaturedImageUrlAttribute()
    {
        return $this->getFirstMediaUrl('featured');
    }

    /**
     * Get all media URLs organized by collection.
     */
    public function getMediaUrls()
    {
        $mediaItems = $this->media()->get();
        $collections = [];

        foreach ($mediaItems as $media) {
            $collection = $media->pivot->collection ?? 'default';
            if (!isset($collections[$collection])) {
                $collections[$collection] = [];
            }
            $collections[$collection][] = [
                'id' => $media->id,
                'url' => $media->url,
                'name' => $media->name,
                'size' => $media->size,
                'mime_type' => $media->mime_type,
            ];
        }

        return $collections;
    }
}