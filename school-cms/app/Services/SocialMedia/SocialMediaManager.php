<?php

namespace App\Services\SocialMedia;

use App\Services\SocialMedia\Platforms\TwitterService;
use App\Services\SocialMedia\Platforms\FacebookService;
use Illuminate\Support\Facades\Log;

class SocialMediaManager
{
    protected $platforms = [];

    public function __construct()
    {
        $this->initializePlatforms();
    }

    protected function initializePlatforms()
    {
        if (config('social_media.twitter.enabled')) {
            $this->platforms['twitter'] = new TwitterService();
        }

        if (config('social_media.facebook.enabled')) {
            $this->platforms['facebook'] = new FacebookService();
        }
    }

    public function postContent($content, array $platforms = null)
    {
        $platforms = $platforms ?? array_keys($this->platforms);
        $results = [];

        foreach ($platforms as $platform) {
            if (!isset($this->platforms[$platform])) {
                $results[$platform] = [
                    'success' => false,
                    'error' => "Platform {$platform} not configured"
                ];
                continue;
            }

            try {
                $result = $this->platforms[$platform]->post($content);
                $results[$platform] = [
                    'success' => true,
                    'post_id' => $result['id'] ?? null,
                    'url' => $result['url'] ?? null,
                    'response' => $result
                ];

                Log::info("Successfully posted to {$platform}", [
                    'content_type' => get_class($content),
                    'content_id' => $content->id,
                    'post_id' => $result['id'] ?? null
                ]);

            } catch (\Exception $e) {
                $results[$platform] = [
                    'success' => false,
                    'error' => $e->getMessage()
                ];

                Log::error("Failed to post to {$platform}", [
                    'content_type' => get_class($content),
                    'content_id' => $content->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $results;
    }

    public function updateContent($content, array $postIds, array $platforms = null)
    {
        $platforms = $platforms ?? array_keys($this->platforms);
        $results = [];

        foreach ($platforms as $platform) {
            if (!isset($this->platforms[$platform]) || !isset($postIds[$platform])) {
                continue;
            }

            try {
                $result = $this->platforms[$platform]->update($postIds[$platform], $content);
                $results[$platform] = [
                    'success' => true,
                    'response' => $result
                ];
            } catch (\Exception $e) {
                $results[$platform] = [
                    'success' => false,
                    'error' => $e->getMessage()
                ];

                Log::error("Failed to update post on {$platform}", [
                    'content_type' => get_class($content),
                    'content_id' => $content->id,
                    'post_id' => $postIds[$platform],
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $results;
    }

    public function deleteContent(array $postIds, array $platforms = null)
    {
        $platforms = $platforms ?? array_keys($this->platforms);
        $results = [];

        foreach ($platforms as $platform) {
            if (!isset($this->platforms[$platform]) || !isset($postIds[$platform])) {
                continue;
            }

            try {
                $result = $this->platforms[$platform]->delete($postIds[$platform]);
                $results[$platform] = [
                    'success' => true,
                    'response' => $result
                ];
            } catch (\Exception $e) {
                $results[$platform] = [
                    'success' => false,
                    'error' => $e->getMessage()
                ];

                Log::error("Failed to delete post on {$platform}", [
                    'post_id' => $postIds[$platform],
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $results;
    }

    public function isEnabled($platform = null)
    {
        if ($platform) {
            return isset($this->platforms[$platform]);
        }

        return !empty($this->platforms);
    }

    public function getEnabledPlatforms()
    {
        return array_keys($this->platforms);
    }
}