<?php

namespace App\Traits;

use Illuminate\Support\Facades\App;

trait HasMultilingualDisplayName
{
    public function getDisplayNameAttribute()
    {
        $locale = App::getLocale();
        $column = "display_name_{$locale}";
        return $this->{$column} ?? $this->display_name_en;
    }
}
