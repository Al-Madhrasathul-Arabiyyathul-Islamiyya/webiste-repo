<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_id',
        'content_type',
        'language',
        'keyword',
    ];

    // Relationships
    public function content()
    {
        return $this->morphTo('content', 'content_type', 'content_id');
    }

    // Scopes
    public function scopeForLanguage($query, $language)
    {
        return $query->where('language', $language);
    }

    public function scopeForContentType($query, $contentType)
    {
        return $query->where('content_type', $contentType);
    }

    public function scopeForKeyword($query, $keyword)
    {
        return $query->where('keyword', 'like', "%{$keyword}%");
    }

    // Methods
    public static function getPopularKeywords($limit = 20, $language = null)
    {
        $query = static::select('keyword')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('keyword')
            ->orderBy('count', 'desc')
            ->limit($limit);

        if ($language) {
            $query->where('language', $language);
        }

        return $query->get();
    }

    public static function addKeywords($contentType, $contentId, $keywords)
    {
        foreach ($keywords as $language => $keywordList) {
            if (is_array($keywordList)) {
                foreach ($keywordList as $keyword) {
                    if (!empty(trim($keyword))) {
                        static::updateOrCreate([
                            'content_type' => $contentType,
                            'content_id' => $contentId,
                            'language' => $language,
                            'keyword' => trim($keyword),
                        ]);
                    }
                }
            }
        }
    }

    public static function removeKeywords($contentType, $contentId, $language = null)
    {
        $query = static::where('content_type', $contentType)
            ->where('content_id', $contentId);

        if ($language) {
            $query->where('language', $language);
        }

        return $query->delete();
    }
}