<?php

namespace App\Traits;

use App\Models\Translation;
use Illuminate\Support\Facades\App;

trait HasTranslations
{
    public function translations()
    {
        return $this->morphMany(Translation::class, 'translatable');
    }

    public function getTranslation($field, $locale = null)
    {
        $locale = $locale ?? App::getLocale();
        
        $translation = $this->translations()
            ->where('field', $field)
            ->where('locale', $locale)
            ->first();

        if (!$translation) {
            return null;
        }
        
        // The Translation model's value attribute handles the content type automatically
        return $translation->value;
    }

    public function setTranslation($field, $locale, $content, $contentType = 'simple')
    {
        $data = [
            'field' => $field,
            'locale' => $locale,
        ];
        
        $updateData = [];
        
        // Determine content type and set appropriate fields
        if (is_array($content) || $contentType === 'rich') {
            // Rich content (Lexical JSON or complex structures)
            $updateData['rich_content'] = $content;
            $updateData['content_type'] = 'rich';
            $updateData['text_content'] = null;
        } else {
            // Simple text content
            $updateData['text_content'] = $content;
            $updateData['content_type'] = 'simple';  
            $updateData['rich_content'] = null;
        }
        
        return $this->translations()->updateOrCreate($data, $updateData);
    }

    public function setTranslations($field, array $translations)
    {
        foreach ($translations as $locale => $content) {
            if (!empty($content)) {
                $this->setTranslation($field, $locale, $content);
            }
        }
    }

    public function getTranslations($field)
    {
        $translations = $this->translations()
            ->where('field', $field)
            ->get()
            ->keyBy('locale');

        $result = [];
        foreach (['dv', 'ar', 'en'] as $locale) {
            $result[$locale] = $translations->has($locale) 
                ? $translations[$locale]->value 
                : null;
        }

        return $result;
    }

    // Magic method to get translations
    public function __get($key)
    {
        // Check if it's a translatable field
        if (in_array($key, $this->translatable ?? [])) {
            return $this->getTranslation($key);
        }

        return parent::__get($key);
    }

    // Get localized content with fallback
    public function getLocalizedContent($field, $locale = null)
    {
        $locale = $locale ?? App::getLocale();
        
        // Try requested locale
        $content = $this->getTranslation($field, $locale);
        
        // Fallback to default locale (dv)
        if (empty($content) && $locale !== 'dv') {
            $content = $this->getTranslation($field, 'dv');
        }
        
        // Fallback to any available translation
        if (empty($content)) {
            $translation = $this->translations()
                ->where('field', $field)
                ->where(function($query) {
                    $query->whereNotNull('text_content')
                          ->orWhereNotNull('rich_content');
                })
                ->first();
            
            if ($translation) {
                // Use the value attribute which handles content type automatically
                $content = $translation->value;
            }
        }

        return $content;
    }

    // Convenient accessor methods
    public function getTitleAttribute()
    {
        return $this->getLocalizedContent('title');
    }

    public function getContentAttribute()
    {
        return $this->getLocalizedContent('content');
    }

    public function getDescriptionAttribute()
    {
        return $this->getLocalizedContent('description');
    }

    public function getExcerptAttribute()
    {
        return $this->getLocalizedContent('excerpt');
    }

    public function getShortDescriptionAttribute()
    {
        return $this->getLocalizedContent('short_description');
    }
}