<?php

return [
    /*
     * Default disk for media storage
     */
    'disk' => env('MEDIA_DISK', 'public'),

    /*
     * File size limits (in bytes)
     */
    'max_file_size' => [
        'image' => env('MAX_IMAGE_SIZE_MB', 10) * 1024 * 1024,
        'document' => env('MAX_FILE_SIZE_MB', 20) * 1024 * 1024,
    ],

    /*
     * Allowed file types
     */
    'allowed_types' => [
        'image' => [
            'image/jpeg',
            'image/png', 
            'image/gif',
            'image/webp',
            'image/avif',
        ],
        'document' => [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document', // DOCX
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // XLSX
            'application/vnd.openxmlformats-officedocument.presentationml.presentation', // PPTX
            'text/plain',
            'text/csv',
        ],
    ],

    /*
     * Image optimization settings
     */
    'image_optimization' => [
        'enabled' => true,
        'quality' => env('IMAGE_QUALITY', 85),
        'max_width' => 2000,
        'max_height' => 2000,
        'generate_webp' => env('GENERATE_WEBP', true),
        'strip_exif' => true,
    ],

    /*
     * Thumbnail generation
     */
    'thumbnails' => [
        'small' => [300, 300],
        'medium' => [800, 800],
        'maintain_aspect_ratio' => true,
    ],

    /*
     * Storage organization
     */
    'path_structure' => [
        'news' => 'news/{year}/{month}/',
        'events' => 'events/{year}/{month}/',
        'galleries' => 'galleries/{id}/',
        'activities' => 'activities/{id}/',
        'downloads' => 'downloads/{category}/',
        'pages' => 'pages/',
        'temp' => 'temp/',
    ],

    /*
     * Media collections
     */
    'collections' => [
        'thumbnail' => [
            'disk' => 'public',
            'single_file' => true,
        ],
        'gallery' => [
            'disk' => 'public',
            'single_file' => false,
        ],
        'attachments' => [
            'disk' => 'public', 
            'single_file' => false,
        ],
        'featured' => [
            'disk' => 'public',
            'single_file' => true,
        ],
    ],
];