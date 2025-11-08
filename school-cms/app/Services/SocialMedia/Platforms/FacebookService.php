<?php

namespace App\Services\SocialMedia\Platforms;

use Facebook\Facebook;
use App\Services\SocialMedia\ContentFormatter;
use Illuminate\Support\Facades\Http;

class FacebookService
{
    protected $facebook;
    protected $pageId;
    protected $pageAccessToken;

    public function __construct()
    {
        $this->facebook = new Facebook([
            'app_id' => config('social_media.facebook.app_id'),
            'app_secret' => config('social_media.facebook.app_secret'),
            'default_graph_version' => 'v18.0',
        ]);

        $this->pageId = config('social_media.facebook.page_id');
        $this->pageAccessToken = config('social_media.facebook.page_access_token');
    }

    public function post($content)
    {
        $language = app()->getLocale();
        $postData = ContentFormatter::formatForPlatform($content, 'facebook', $language);
        
        $parameters = [
            'message' => $postData['message'],
            'access_token' => $this->pageAccessToken
        ];

        // Add link if present
        if (!empty($postData['link'])) {
            $parameters['link'] = $postData['link'];
        }

        // Upload and attach media if present
        if (!empty($postData['media'])) {
            $mediaId = $this->uploadMedia($postData['media'][0]); // Facebook typically uses one main image
            if ($mediaId) {
                $parameters['object_attachment'] = $mediaId;
            }
        }

        try {
            $response = $this->facebook->post("/{$this->pageId}/feed", $parameters);
            $graphNode = $response->getGraphNode();

            return [
                'id' => $graphNode['id'],
                'url' => "https://www.facebook.com/{$graphNode['id']}",
                'response' => $graphNode->asArray()
            ];

        } catch (\Facebook\Exceptions\FacebookException $e) {
            throw new \Exception('Facebook API Error: ' . $e->getMessage());
        }
    }

    public function update($postId, $content)
    {
        $language = app()->getLocale();
        $postData = ContentFormatter::formatForPlatform($content, 'facebook', $language);
        
        $parameters = [
            'message' => $postData['message'],
            'access_token' => $this->pageAccessToken
        ];

        try {
            $response = $this->facebook->post("/{$postId}", $parameters);
            return $response->getGraphNode()->asArray();

        } catch (\Facebook\Exceptions\FacebookException $e) {
            throw new \Exception('Facebook API Error: ' . $e->getMessage());
        }
    }

    public function delete($postId)
    {
        try {
            $response = $this->facebook->delete("/{$postId}", [
                'access_token' => $this->pageAccessToken
            ]);
            
            return $response->getGraphNode()->asArray();

        } catch (\Facebook\Exceptions\FacebookException $e) {
            throw new \Exception('Facebook API Error: ' . $e->getMessage());
        }
    }

    protected function uploadMedia($mediaUrl)
    {
        try {
            // Download the image
            $imageContent = Http::get($mediaUrl)->body();
            
            if (empty($imageContent)) {
                return null;
            }

            // Save temporarily
            $tempPath = storage_path('app/temp/') . uniqid() . '.jpg';
            if (!file_exists(dirname($tempPath))) {
                mkdir(dirname($tempPath), 0755, true);
            }
            file_put_contents($tempPath, $imageContent);

            // Upload to Facebook
            $response = $this->facebook->post("/{$this->pageId}/photos", [
                'source' => $this->facebook->fileToUpload($tempPath),
                'published' => false, // Upload but don't publish yet
                'access_token' => $this->pageAccessToken
            ]);

            // Clean up temp file
            if (file_exists($tempPath)) {
                unlink($tempPath);
            }

            $graphNode = $response->getGraphNode();
            return $graphNode['id'];

        } catch (\Exception $e) {
            \Log::error('Failed to upload media to Facebook: ' . $e->getMessage());
            return null;
        }
    }

    public function isConfigured()
    {
        return !empty(config('social_media.facebook.app_id')) &&
               !empty(config('social_media.facebook.app_secret')) &&
               !empty(config('social_media.facebook.page_access_token')) &&
               !empty(config('social_media.facebook.page_id'));
    }
}