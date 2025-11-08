<?php

namespace App\Traits;

use App\Models\Meta;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasMeta
{
    public function meta(): MorphMany
    {
        return $this->morphMany(Meta::class, 'metable');
    }

    public function getMeta($key, $default = null)
    {
        return Meta::getMeta($this, $key, $default);
    }

    public function setMeta($key, $value)
    {
        return Meta::setMeta($this, $key, $value);
    }

    public function removeMeta($key = null)
    {
        return Meta::removeMeta($this, $key);
    }

    public function getAllMeta()
    {
        return Meta::getAllMeta($this);
    }
}
