<?php

namespace App\Services\SocialMedia;

use App\Models\News;
use App\Models\Event;
use Illuminate\Support\Str;

class ContentFormatter
{
    public static function formatForPlatform($content, $platform, $language = 'en')
    {
        $method = 'format' . ucfirst($platform);
        
        if (!method_exists(static::class, $method)) {
            throw new \InvalidArgumentException("Unsupported platform: {$platform}");
        }

        return static::$method($content, $language);
    }

    protected static function formatTwitter($content, $language = 'en')
    {
        $limit = config('social_media.twitter.character_limit', 280);
        $hashtags = config("social_media.twitter.hashtags.{$language}", []);

        $text = static::generateText($content, $language);
        $url = static::getContentUrl($content);
        $hashtagText = !empty($hashtags) ? ' ' . implode(' ', $hashtags) : '';

        // Calculate available space for text
        $reservedSpace = strlen($url) + strlen($hashtagText) + 10; // 10 for spacing and ellipsis
        $availableSpace = $limit - $reservedSpace;

        if (strlen($text) > $availableSpace) {
            $text = Str::limit($text, $availableSpace - 3) . '...';
        }

        $post = trim($text . "\n\n" . $url . $hashtagText);

        return [
            'text' => $post,
            'media' => static::getMediaUrls($content),
        ];
    }

    protected static function formatFacebook($content, $language = 'en')
    {
        $limit = config('social_media.facebook.character_limit', 2000);
        
        $text = static::generateText($content, $language, true); // Allow longer text for Facebook
        $url = static::getContentUrl($content);

        if (strlen($text) > $limit - 100) { // Reserve space for URL
            $text = Str::limit($text, $limit - 100);
        }

        return [
            'message' => $text,
            'link' => $url,
            'media' => static::getMediaUrls($content),
        ];
    }

    protected static function generateText($content, $language = 'en', $allowLong = false)
    {
        $title = $content->getLocalizedContent('title', $language) ?: $content->title;
        
        // Get description/content based on content type
        $description = '';
        
        if ($content instanceof News) {
            $description = $content->getLocalizedContent('excerpt', $language) 
                ?: $content->getLocalizedContent('content', $language)
                ?: $content->excerpt 
                ?: $content->content;
        } elseif ($content instanceof Event) {
            $description = $content->getLocalizedContent('description', $language) ?: $content->description;
            
            // Add event details
            $eventDetails = "\n\n📅 " . $content->event_start->format('M j, Y g:i A');
            if ($content->location) {
                $eventDetails .= "\n📍 " . $content->location;
            }
            $description .= $eventDetails;
        }

        // Clean HTML tags
        $description = strip_tags($description);
        
        // Combine title and description
        $text = $title;
        if ($description && $description !== $title) {
            $text .= "\n\n" . $description;
        }

        // Limit length if not allowing long text
        if (!$allowLong && strlen($text) > 200) {
            $text = Str::limit($text, 200);
        }

        return trim($text);
    }

    protected static function getContentUrl($content)
    {
        // Generate appropriate URL based on content type
        switch (get_class($content)) {
            case News::class:
                return url("/news/{$content->slug}");
            case Event::class:
                return url("/events/{$content->slug}");
            default:
                return config('app.url');
        }
    }

    protected static function getMediaUrls($content)
    {
        $media = [];
        
        // Get featured image
        $featuredImage = $content->getFirstMedia('featured');
        if ($featuredImage) {
            $media[] = $featuredImage->getUrl();
        }

        // Get additional images (limited to 4 for Twitter, more for Facebook)
        $galleryImages = $content->getMedia('gallery');
        foreach ($galleryImages->take(3) as $image) { // Take up to 3 additional images
            $media[] = $image->getUrl();
        }

        return $media;
    }

    public static function shouldAutoPost($content)
    {
        // Check if global auto-posting is enabled
        if (!config('social_media.enabled', true)) {
            return false;
        }

        // Check content-specific auto-post setting
        if (isset($content->auto_post_social) && !$content->auto_post_social) {
            return false;
        }

        // Check content type auto-post settings
        $contentType = match (get_class($content)) {
            News::class => 'news',
            Event::class => 'events',
            default => null,
        };

        if ($contentType && !config("social_media.auto_post.{$contentType}", false)) {
            return false;
        }

        // Only auto-post published content
        return $content->status === 'published';
    }
}