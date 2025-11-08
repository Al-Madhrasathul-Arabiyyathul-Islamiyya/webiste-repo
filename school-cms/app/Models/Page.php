<?php

namespace App\Models;

use App\Services\ContentConversionService;
use App\Traits\HasTranslations;
use App\Traits\HasMedia;
use App\Traits\HasAuthor;
use App\Traits\HasStatus;
use App\Traits\HasFeatured;
use App\Traits\HasSlug;
use App\Traits\HasMeta;
use App\Traits\HasKeywords;
use App\Models\Lookups\PageContentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Page extends Model
{
    use HasFactory, HasTranslations, HasMedia, HasAuthor, HasStatus, HasFeatured, HasSlug, HasMeta, HasKeywords;

    /**
     * Fields that are translatable via HasTranslations trait
     */
    protected $translatable = ['title', 'content', 'excerpt'];

    protected $fillable = [
        'slug',
        'featured',
        'author_id',
        'meta',
        'page_content_type_id',
        'content_status_id',
    ];

    protected $casts = [
        'featured' => 'boolean',
    ];

    public function pageContentType(): BelongsTo
    {
        return $this->belongsTo(PageContentType::class);
    }

    public function scopeByType($query, $type)
    {
        return $query->whereHas('pageContentType', function ($q) use ($type) {
            $q->where('name', $type);
        });
    }

    public function scopeInstitutional($query)
    {
        return $query->whereHas('pageContentType', function ($q) {
            $q->where('name', 'institutional');
        });
    }

    // Accessors
    public function getReadingTimeAttribute(): int
    {
        $content = strip_tags($this->content ?? '');
        $wordCount = str_word_count($content);
        return max(1, ceil($wordCount / 200)); // Average reading speed: 200 words per minute
    }

    // Lexical Content Conversion Methods
    
    /**
     * Get content as HTML for API responses (converted from Lexical JSON)
     */
    public function getContentHtmlAttribute(): ?string
    {
        $content = $this->getTranslation('content', app()->getLocale());
        
        if (empty($content)) {
            return null;
        }
        
        // If content is already a string (HTML), return as-is
        if (is_string($content)) {
            return $content;
        }
        
        // Convert Lexical JSON to HTML
        $conversionService = app(ContentConversionService::class);
        return $conversionService->convertToHtml($content);
    }
    
    /**
     * Get content as HTML for specific language
     */
    public function getContentHtmlForLanguage(string $language): ?string
    {
        $content = $this->getTranslation('content', $language);
        
        if (empty($content)) {
            return null;
        }
        
        // If content is already a string (HTML), return as-is
        if (is_string($content)) {
            return $content;
        }
        
        // Convert Lexical JSON to HTML
        $conversionService = app(ContentConversionService::class);
        return $conversionService->convertToHtml($content);
    }
    
    /**
     * Store Lexical content and cache HTML version
     */
    public function setLexicalContent(array $lexicalData, string $language = null): void
    {
        $language = $language ?? app()->getLocale();
        
        // Store Lexical JSON format
        $this->setTranslation('content', $language, $lexicalData);
        
        // Optionally cache HTML version for performance
        $conversionService = app(ContentConversionService::class);
        $htmlContent = $conversionService->convertToHtml($lexicalData);
        
        // Store HTML version in meta for quick API access
        $meta = $this->meta ?? [];
        $meta["content_html_{$language}"] = $htmlContent;
        $this->meta = $meta;
    }
    
    /**
     * Get cached HTML content from meta (for performance)
     */
    public function getCachedContentHtml(string $language = null): ?string
    {
        $language = $language ?? app()->getLocale();
        $meta = $this->meta ?? [];
        
        return $meta["content_html_{$language}"] ?? null;
    }
    
    /**
     * Helper method to get page by content type and slug
     */
    public static function findByTypeAndSlug(string $type, string $slug): ?self
    {
        return static::where('slug', $slug)
            ->whereHas('pageContentType', function ($q) use ($type) {
                $q->where('name', $type);
            })
            ->published()
            ->first();
    }
    
    /**
     * Get institutional pages (About Us, Mission, Vision, etc.)
     */
    public static function getInstitutionalPages(): array
    {
        return static::institutional()
            ->published()
            ->orderBy('slug')
            ->get()
            ->keyBy('slug')
            ->toArray();
    }
}
