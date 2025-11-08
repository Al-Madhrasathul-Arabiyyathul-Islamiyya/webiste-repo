<?php

namespace App\Models\Lookups;

use App\Traits\HasMultilingualDisplayName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DownloadFileType extends Model
{
    use HasMultilingualDisplayName, HasFactory;

    protected $fillable = ['name', 'display_name_en', 'display_name_dv', 'display_name_ar', 'mime_type'];
}