<?php

namespace App\Models;

use App\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory, HasTranslations;

    /**
     * Fields that are translatable via HasTranslations trait
     */
    protected $translatable = [];

    protected $fillable = [
        'group',
        'key',
        'is_translatable',
        'value',
    ];

    protected $casts = [
        'is_translatable' => 'boolean',
    ];

    /**
     * Get settings by group
     */
    public function scopeGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    /**
     * Get a specific setting value
     */
    public static function getValue(string $group, string $key, ?string $locale = null, $default = null)
    {
        $setting = static::where('group', $group)->where('key', $key)->first();
        
        if (!$setting) {
            return $default;
        }

        if ($setting->is_translatable && $locale) {
            return $setting->getTranslation($key, $locale) ?? $default;
        }

        return $setting->value ?? $default;
    }

    /**
     * Set a specific setting value
     */
    public static function setValue(string $group, string $key, $value, ?string $locale = null): self
    {
        $setting = static::firstOrCreate([
            'group' => $group,
            'key' => $key,
        ], [
            'is_translatable' => $locale !== null,
        ]);

        if ($locale && $setting->is_translatable) {
            $setting->setTranslation($key, $locale, $value);
            $setting->save();
        } else {
            $setting->update(['value' => $value]);
        }

        return $setting;
    }

    /**
     * Get translated settings for a group
     */
    public static function getGroupTranslated(string $group, string $locale): array
    {
        $settings = static::where('group', $group)->get();
        $result = [];

        foreach ($settings as $setting) {
            if ($setting->is_translatable) {
                $result[$setting->key] = $setting->getTranslation($setting->key, $locale);
            } else {
                $result[$setting->key] = $setting->value;
            }
        }

        return $result;
    }

    /**
     * Helper method to get translatable setting
     */
    public static function getTranslated(string $group, string $key, string $locale, $default = null)
    {
        return static::getValue($group, $key, $locale, $default);
    }

    /**
     * Helper method to set translatable setting
     */
    public static function setTranslated(string $group, string $key, string $locale, $value): self
    {
        return static::setValue($group, $key, $value, $locale);
    }
}
