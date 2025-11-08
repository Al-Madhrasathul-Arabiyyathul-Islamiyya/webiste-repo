<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meta extends Model
{
    use HasFactory;

    protected $fillable = [
        'metable_id',
        'metable_type',
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    // Relationships
    public function metable()
    {
        return $this->morphTo();
    }

    // Scopes
    public function scopeForKey($query, $key)
    {
        return $query->where('key', $key);
    }

    public function scopeForModel($query, $model)
    {
        return $query->where([
            'metable_type' => get_class($model),
            'metable_id' => $model->id,
        ]);
    }

    // Methods
    public static function setMeta($model, $key, $value)
    {
        return static::updateOrCreate([
            'metable_type' => get_class($model),
            'metable_id' => $model->id,
            'key' => $key,
        ], [
            'value' => $value,
        ]);
    }

    public static function getMeta($model, $key, $default = null)
    {
        $meta = static::where([
            'metable_type' => get_class($model),
            'metable_id' => $model->id,
            'key' => $key,
        ])->first();

        return $meta ? $meta->value : $default;
    }

    public static function removeMeta($model, $key = null)
    {
        $query = static::where([
            'metable_type' => get_class($model),
            'metable_id' => $model->id,
        ]);

        if ($key) {
            $query->where('key', $key);
        }

        return $query->delete();
    }

    public static function getAllMeta($model)
    {
        return static::where([
            'metable_type' => get_class($model),
            'metable_id' => $model->id,
        ])->pluck('value', 'key');
    }
}