<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Translation extends Model
{
    use HasFactory;
    protected $fillable = [
        'translatable_type',
        'translatable_id', 
        'field',
        'locale',
        'text_content',
        'rich_content',
        'content_type',
    ];

    protected $casts = [
        'text_content' => 'string',
        'rich_content' => 'json',
    ];

    public function translatable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the appropriate content value based on content type.
     * Provides backward compatibility with legacy 'value' access.
     */
    public function getValueAttribute()
    {
        return $this->content_type === 'rich' ? $this->rich_content : $this->text_content;
    }

    /**
     * Get the content value - alias for getValueAttribute for clarity.
     */
    public function getContentAttribute()
    {
        return $this->getValueAttribute();
    }
}