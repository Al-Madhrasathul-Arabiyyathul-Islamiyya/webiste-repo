<?php

namespace App\Traits;

trait HasFeatured
{
    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }
}
