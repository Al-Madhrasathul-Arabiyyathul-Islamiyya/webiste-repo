<?php

namespace App\Traits;

use App\Models\Keyword;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasKeywords
{
    public function keywords(): MorphMany
    {
        return $this->morphMany(Keyword::class, 'content', 'content_type', 'content_id');
    }

    public function addKeywords(array $keywords)
    {
        return Keyword::addKeywords(static::class, $this->id, $keywords);
    }

    public function removeKeywords($language = null)
    {
        return Keyword::removeKeywords(static::class, $this->id, $language);
    }
}
