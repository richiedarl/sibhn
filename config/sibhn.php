<?php

return [
    'video_upload' => [
        // Maximum allowed uploaded video size in megabytes (further bounded by PHP ini limits).
        'max_mb' => (int) env('SIBHN_VIDEO_MAX_MB', 50),
        'disk' => 'public',
        'directory' => 'videos',
        'allowed_extensions' => ['mp4', 'webm', 'mov'],
        'allowed_mime_types' => [
            'video/mp4',
            'video/webm',
            'video/quicktime',
        ],
    ],
];
