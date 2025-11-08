<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Media extends Model
{
    use HasFactory;

    protected $fillable = [
        'mediable_type',
        'mediable_id',
        'collection_name',
        'name',
        'file_name',
        'mime_type',
        'disk',
        'size',
        'manipulations',
        'custom_properties',
        'generated_conversions',
        'responsive_images',
        'order_column',
    ];

    protected $casts = [
        'manipulations' => 'array',
        'custom_properties' => 'array',
        'generated_conversions' => 'array',
        'responsive_images' => 'array',
        'size' => 'integer',
        'order_column' => 'integer',
    ];

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getUrl(string $conversion = ''): string
    {
        if (!empty($conversion) && isset($this->generated_conversions[$conversion])) {
            return Storage::disk($this->disk)->url($this->generated_conversions[$conversion]);
        }

        return Storage::disk($this->disk)->url('media/' . $this->file_name);
    }

    public function getPath(string $conversion = ''): string
    {
        if (!empty($conversion) && isset($this->generated_conversions[$conversion])) {
            return Storage::disk($this->disk)->path($this->generated_conversions[$conversion]);
        }

        return Storage::disk($this->disk)->path('media/' . $this->file_name);
    }

    public function delete()
    {
        // Delete the main file
        Storage::disk($this->disk)->delete('media/' . $this->file_name);

        // Delete conversions
        foreach ($this->generated_conversions as $path) {
            Storage::disk($this->disk)->delete($path);
        }

        return parent::delete();
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function getHumanReadableSize(): string
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}