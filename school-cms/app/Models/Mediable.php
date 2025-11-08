<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mediable extends Model
{
    use HasFactory;

    protected $fillable = [
        'media_id',
        'mediable_id',
        'mediable_type',
        'collection',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    // Relationships
    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    public function mediable()
    {
        return $this->morphTo();
    }

    // Scopes
    public function scopeCollection($query, $collection)
    {
        return $query->where('collection', $collection);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}