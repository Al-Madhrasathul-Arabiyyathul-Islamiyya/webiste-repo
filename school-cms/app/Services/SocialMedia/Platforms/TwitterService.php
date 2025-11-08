<?php

namespace App\Services\SocialMedia\Platforms;

use Abraham\TwitterOAuth\TwitterOAuth;
use App\Services\SocialMedia\ContentFormatter;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class TwitterService
{
    protected $connection;

    public function __construct()
    {
        $this->connection = new TwitterOAuth(
            config('social_media.twitter.consumer_key'),
            config('social_media.twitter.consumer_secret'),
            config('social_media.twitter.access_token'),
            config('social_media.twitter.access_token_secret')
        );
    }

    public function post($content)
    {
        $language = app()->getLocale();
        $postData = ContentFormatter::formatForPlatform($content, 'twitter', $language);
        
        $mediaIds = [];
        
        // Upload media if present
        if (!empty($postData['media'])) {
            $mediaIds = $this->uploadMedia($postData['media']);
        }

        $parameters = [
            'text' => $postData['text']
        ];

        if (!empty($mediaIds)) {
            $parameters['media'] = ['media_ids' => $mediaIds];
        }

        $response = $this->connection->post('tweets', $parameters, true);

        if ($this->connection->getLastHttpCode() !== 201) {
            throw new \Exception('Twitter API Error: ' . json_encode($response));
        }

        return [
            'id' => $response->data->id,
            'url' => "https://twitter.com/i/web/status/{$response->data->id}",
            'response' => $response
        ];
    }

    public function update($postId, $content)
    {
        // Twitter doesn't support editing tweets, so we'll delete and repost
        // In a production environment, you might want to just log this limitation
        throw new \Exception('Twitter does not support editing tweets');
    }

    public function delete($postId)
    {
        $response = $this->connection->delete("tweets/{$postId}");

        if (!in_array($this->connection->getLastHttpCode(), [200, 404])) {
            throw new \Exception('Twitter API Error: ' . json_encode($response));
        }

        return $response;
    }

    protected function uploadMedia(array $mediaUrls)
    {
        $mediaIds = [];

        foreach (array_slice($mediaUrls, 0, 4) as $mediaUrl) { // Twitter allows max 4 images
            try {
                // Download the image
                $imageContent = Http::get($mediaUrl)->body();
                
                if (empty($imageContent)) {
                    continue;
                }

                // Save temporarily
                $tempPath = storage_path('app/temp/') . uniqid() . '.jpg';
                if (!file_exists(dirname($tempPath))) {
                    mkdir(dirname($tempPath), 0755, true);
                }
                file_put_contents($tempPath, $imageContent);

                // Upload to Twitter
                $media = $this->connection->upload('media/upload', [
                    'media' => $tempPath
                ]);

                if (isset($media->media_id_string)) {
                    $mediaIds[] = $media->media_id_string;
                }

                // Clean up temp file
                if (file_exists($tempPath)) {
                    unlink($tempPath);
                }

            } catch (\Exception $e) {
                // Log error but continue with other images
                \Log::error('Failed to upload media to Twitter: ' . $e->getMessage());
            }
        }

        return $mediaIds;
    }

    public function isConfigured()
    {
        return !empty(config('social_media.twitter.consumer_key')) &&
               !empty(config('social_media.twitter.consumer_secret')) &&
               !empty(config('social_media.twitter.access_token')) &&
               !empty(config('social_media.twitter.access_token_secret'));
    }
}