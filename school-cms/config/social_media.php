<?php

return [
    /*
     * Enable/disable social media auto-posting globally
     */
    'enabled' => env('SOCIAL_AUTO_POST_ENABLED', true),

    /*
     * Auto-posting settings per content type
     */
    'auto_post' => [
        'news' => env('SOCIAL_AUTO_POST_NEWS', true),
        'events' => env('SOCIAL_AUTO_POST_EVENTS', true),
        'activities' => env('SOCIAL_AUTO_POST_ACTIVITIES', false),
        'announcements' => env('SOCIAL_AUTO_POST_ANNOUNCEMENTS', false),
    ],

    /*
     * Twitter/X Configuration
     */
    'twitter' => [
        'enabled' => !empty(env('TWITTER_CONSUMER_KEY')),
        'consumer_key' => env('TWITTER_CONSUMER_KEY'),
        'consumer_secret' => env('TWITTER_CONSUMER_SECRET'),
        'access_token' => env('TWITTER_ACCESS_TOKEN'),
        'access_token_secret' => env('TWITTER_ACCESS_TOKEN_SECRET'),
        'bearer_token' => env('TWITTER_BEARER_TOKEN'),
        'character_limit' => 280,
        'hashtags' => [
            'dv' => ['#މަދރަސާ', '#ޚަބަރު'],
            'ar' => ['#المدرسة', '#أخبار'],
            'en' => ['#school', '#news'],
        ],
    ],

    /*
     * Facebook Configuration
     */
    'facebook' => [
        'enabled' => !empty(env('FACEBOOK_APP_ID')),
        'app_id' => env('FACEBOOK_APP_ID'),
        'app_secret' => env('FACEBOOK_APP_SECRET'),
        'page_access_token' => env('FACEBOOK_PAGE_ACCESS_TOKEN'),
        'page_id' => env('FACEBOOK_PAGE_ID'),
        'character_limit' => 2000,
    ],

    /*
     * Content formatting settings
     */
    'formatting' => [
        'excerpt_length' => 200,
        'include_url' => true,
        'url_shortener' => null, // Future: bit.ly, tinyurl, etc.
    ],

    /*
     * Retry settings for failed posts
     */
    'retry' => [
        'max_attempts' => 3,
        'delay_seconds' => 300, // 5 minutes
    ],

    /*
     * Logging settings
     */
    'logging' => [
        'enabled' => true,
        'channel' => 'social_media', // Custom log channel
    ],
];